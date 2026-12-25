<?php

namespace App\Http\Controllers;

use App\Models\AuthSession;
use App\Models\BranchUser;
use App\Models\Delivery;
use App\Models\User;
use App\Services\Customer\CustomerAuthAndProfileService;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class ShipperSessionController
{
    public function __construct(private CustomerAuthAndProfileService $auth) {}

    public static function staff()
    {
        return BranchUser::onDuty()->whereHas('user', fn ($q) => $q->where('status', 'active'))->whereHas('branch', fn ($q) => $q->where('status', 'active'))->whereHas('roles', fn ($q) => $q->where('roles.code', 'shipper'));
    }

    public function challenge(Request $r)
    {
        $r->validate(['email' => 'required|email', 'password' => 'required|string', 'branch' => 'required|string|max:32']);
        $u = User::where('email', $r->email)->first();
        abort_unless($u && Hash::check($r->password, $u->password_hash), 401, 'Sai thông tin đăng nhập.');
        $staff = self::staff()->where('user_id', $u->id)->whereHas('branch', fn ($q) => $q->where('code', $r->branch))->first();
        abort_unless($staff, 403, 'Không có quyền giao hàng tại chi nhánh.');
        $key = Str::random(40);
        $pin = (string) random_int(100000, 999999);
        $local = app()->environment('local', 'testing');
        if (! $local) {
            abort_if(in_array(config('mail.default'), ['log', 'array', null]), 503, 'Chưa cấu hình gửi mã.');
            Mail::raw("Mã vào ca FreshMart $pin có hiệu lực 5 phút.", fn ($m) => $m->to($u->email)->subject('Mã vào ca'));
        }
        Cache::put('ship:'.$key, [$staff->id, hash_hmac('sha256', $pin, $u->password_hash)], 300);

        return ['data' => ['challenge' => $key, 'local_code' => $local ? $pin : null]];
    }

    public function login(Request $r)
    {
        $r->validate(['challenge' => 'required|string|size:40', 'otp' => 'required|digits:6', 'device' => 'required|string|max:120']);
        $key = 'ship:'.$r->challenge;

        return Cache::lock($key.':lock', 10)->block(3, function () use ($key, $r) {
            abort_if(RateLimiter::tooManyAttempts($key.':otp', 5), 429);
            RateLimiter::hit($key.':otp', 300);
            [$id,$digest] = Cache::get($key, [null, null]);
            $staff = self::staff()->find($id);
            abort_unless($staff && hash_equals($digest, hash_hmac('sha256', (string) $r->otp, $staff->user->password_hash)), 401, 'Mã không đúng hoặc hết hạn.');
            Cache::forget($key);

            return DB::transaction(function () use ($staff, $r) {
                $session = new AuthSession(['user_id' => $staff->user_id, 'client_type' => 'shipper_app', 'device_name' => $r->device, 'public_id' => (string) Str::uuid(), 'ip_address' => $r->ip(), 'last_seen_at' => now(), 'expires_at' => now()->addHours(12)]);
                $session->shipper_staff_id = $staff->id;
                $session->save();
                $refresh = Str::random(64);
                $session->refreshTokens()->create(['token_hash' => hash('sha256', $refresh), 'expires_at' => $session->expires_at]);

                return $this->tokens($session, $refresh);
            });
        });
    }

    private function tokens(AuthSession $s, string $refresh)
    {
        $staff = $this->authorized($s);

        return ['data' => ['access_token' => Crypt::encryptString('ship:'.$s->id.':'.now()->addMinutes(30)->timestamp), 'refresh_token' => $refresh, 'branch' => $staff->branch->code, 'name' => $staff->user->name, 'staff_id' => $staff->id]];
    }

    public function refresh(Request $r)
    {
        $data = $this->auth->rotateRefreshToken($r->validate(['refresh_token' => 'required|string|size:64'])['refresh_token'], 'shipper_app');
        if (isset($data['revoked'])) {
            return response()->json(['error' => ['code' => 'SESSION_REVOKED', 'message' => 'Phiên đăng nhập không còn hiệu lực.']], 401);
        }

        abort_if(isset($data['reused']), 401);

        return $this->tokens($data['session'], $data['refresh_token']);
    }

    private function authorized(AuthSession $s)
    {
        $staff = self::staff()->where('user_id', $s->user_id)->find($s->shipper_staff_id);
        if (! $staff) {
            $this->auth->revokeMySession($s->user_id, $s->id);
            self::audit($s->shipper_staff_id, $s->user_id, 'access_blocked', self::current($s->shipper_staff_id)?->id);
            abort(403, 'Phân công đã bị khóa.');
        }

        return $staff;
    }

    public function handle(Request $r, \Closure $next)
    {
        try {
            $raw = Crypt::decryptString((string) $r->bearerToken());
        } catch (DecryptException) {
            abort(401);
        }
        abort_unless(preg_match('/^ship:(\d+):(\d+)$/D', $raw, $m) && $m[2] > now()->timestamp, 401);
        $s = AuthSession::where('client_type', 'shipper_app')->whereNull('revoked_at')->where('expires_at', '>', now())->find($m[1]);
        abort_unless($s, 401);
        $staff = $this->authorized($s);
        $r->attributes->set('shipper', $staff);
        $r->attributes->set('device_session', $s);
        $r->setUserResolver(fn () => $staff->user);
        $response = $next($r);
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }

    public static function audit($staff, $actor, $action, $shift = null, $note = null)
    {
        DB::table('shipper_audits')->insert(['branch_user_id' => $staff, 'actor_id' => $actor, 'action' => $action, 'shipper_shift_id' => $shift, 'note' => $note, 'created_at' => now()]);
    }

    public function device(Request $r)
    {
        $s = $r->attributes->get('device_session');
        $r->validate(['platform' => 'required|in:ios,android,web', 'token' => 'nullable|string|max:160']);
        $s->pushDevices()->whereNull('disabled_at')->update(['disabled_at' => now()]);
        if ($r->filled('token')) {
            $s->pushDevices()->create(['platform' => $r->platform, 'provider' => 'native', 'push_token' => Crypt::encryptString($r->token), 'last_seen_at' => now()]);
        }

        return ['data' => true];
    }

    public function logout(Request $r)
    {
        $this->auth->revokeMySession($r->user()->id, $r->attributes->get('device_session')->id);

        return ['data' => true];
    }

    public static function current($staff)
    {
        return DB::table('shipper_shifts')->where('branch_user_id', $staff)->whereNull('ended_at')->where('expires_at', '>', now())->lockForUpdate()->first();
    }

    public function shift(Request $r)
    {
        $staff = $r->attributes->get('shipper');

        return DB::transaction(function () use ($r, $staff) {
            BranchUser::lockForUpdate()->findOrFail($staff->id);
            $shift = self::current($staff->id);
            if ($r->isMethod('POST')) {
                $action = $r->validate(['action' => 'required|in:start,ready,pause,end,sync'])['action'];
                $table = DB::table('shipper_shifts');
                $note = null;
                if ($action === 'sync' && $r->filled('delivery_id')) {
                    $r->validate(['delivery_id' => 'required|integer', 'operation' => 'required|in:claim,release,issues,complete', 'key' => 'required|string|max:100']);
                    $delivery = Delivery::whereHas('order', fn ($q) => $q->where('branch_id', $staff->branch_id))->findOrFail($r->delivery_id);
                    $key = 'trip:'.hash('sha256', json_encode([$staff->user_id, (string) $delivery->id, $r->operation, $r->key]));
                    $recorded = $delivery->events()->where('operation_key', $key)->exists();
                    $note = "delivery=$delivery->id op=$r->operation ".($recorded ? 'recorded' : 'unconfirmed');
                }
                if ($action === 'start') {
                    abort_if($shift, 409);
                    $table->where('branch_user_id', $staff->id)->whereNull('ended_at')->update(['state' => 'expired', 'ended_at' => now()]);
                    $table->insert(['branch_user_id' => $staff->id, 'state' => 'pause', 'started_at' => now(), 'expires_at' => $r->attributes->get('device_session')->expires_at]);
                    $shift = self::current($staff->id);
                } elseif ($action !== 'sync') {
                    abort_unless($shift, 409);
                    if ($action === 'end') {
                        abort_if(Delivery::where('shipper_shift_id', $shift->id)->whereNotIn('status', ['delivered', 'returned', 'cancelled'])->exists() || $staff->codCollections()->where('shipper_shift_id', $shift->id)->where('status', '!=', 'settled')->exists(), 409, 'Còn chuyến hoặc COD chưa xử lý.');
                        foreach (AuthSession::where('shipper_staff_id', $staff->id)->whereNull('revoked_at')->get() as $s) {
                            $this->auth->revokeMySession($staff->user_id, $s->id);
                        }
                    }
                    $table->where('id', $shift->id)->update(['state' => $action, 'ended_at' => $action === 'end' ? now() : null]);
                }
                self::audit($staff->id, $staff->user_id, $action, $shift?->id, $note);
                $shift = self::current($staff->id);
            }

            $collections = $shift ? $staff->codCollections()->where('shipper_shift_id', $shift->id)->with('settlementItem')->get()->map(fn ($c) => $c->only(['id', 'delivery_id', 'amount', 'status']) + ['received' => $c->settlementItem?->allocated_received_amount]) : [];

            return ['data' => ['shift' => $shift, 'collections' => $collections]];
        }, 3);
    }
}
