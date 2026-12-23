<?php

namespace Tests\Feature;

use App\Http\Controllers\ShipperDeliveryController as Trip;
use App\Models\Delivery;
use App\Models\Order;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\BranchOperationsSeeder;
use Database\Seeders\BranchStaffSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\StoreSampleTestCase;

class PhaseTwoTest extends StoreSampleTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([BranchStaffSeeder::class, BranchOperationsSeeder::class]);
    }

    private function shipLogin(string $branch = 'FM01', string $prefix = 'shipper')
    {
        $email = $prefix.'.'.strtolower($branch).'@freshmart.test';
        $password = Str::random(24);
        User::where('email', $email)->firstOrFail()->update(['password_hash' => $password]);
        $c = $this->postJson('/api/v1/shipper/challenge', compact('email', 'password', 'branch'))->assertOk()->json('data');
        $input = ['challenge' => $c['challenge'], 'otp' => $c['local_code'], 'device' => 'QA'];
        $data = $this->postJson('/api/v1/shipper/login', $input)->assertOk()->json('data');
        $this->withToken($data['access_token']);

        return $data;
    }

    private function shift($action)
    {
        return $this->postJson('/api/v1/shipper/shift', compact('action'));
    }

    private function ready($branch = 'FM01', $prefix = 'shipper')
    {
        $s = $this->shipLogin($branch, $prefix);
        $this->shift('start')->assertOk();
        $this->shift('ready')->assertOk();

        return $s['access_token'];
    }

    private function offer($id = 2)
    {
        $d = Delivery::findOrFail($id);
        $this->login('quanly.'.strtolower($d->order->branch->code));
        $url = '/api/v1/admin/orders/'.$d->order_id;
        $this->postJson($url.'/status', ['status' => 'preparing'])->assertOk();
        $this->postJson($url.'/pack')->assertOk();
        $this->op($id, 'offer', ['note' => 'Chuyển từ web'])->assertOk();

        return $d->fresh();
    }

    private function op($id, $action, $body = [])
    {
        $prefix = in_array($action, ['claim', 'release', 'issues', 'complete']) ? '' : 'admin/';

        return $this->postJson("/api/v1/{$prefix}deliveries/$id/$action", $body + ['version' => Delivery::findOrFail($id)->version, 'key' => (string) Str::uuid()]);
    }

    private function pickup($id = 2)
    {
        $d = $this->offer($id);
        $branch = $d->order->branch->code;
        $token = $this->ready($branch);
        $this->op($id, 'claim')->assertOk();
        $this->login('quanly.'.strtolower($branch));
        $this->op($id, 'handover', ['code' => $d->order->order_number, 'bags' => 2, 'sealed' => true])->assertOk();
        $this->withToken($token);

        return $token;
    }

    public function test_claim_release_competing_shifts_and_branch_isolation(): void
    {
        $d = $this->offer();
        $this->ready('FM02');
        $this->getJson('/api/v1/deliveries/2')->assertNotFound();
        $this->op(2, 'claim')->assertNotFound();
        $this->login('quanly.fm02');
        $this->op(2, 'offer')->assertForbidden();
        $token = $this->ready();
        $this->getJson('/api/v1/deliveries/2')->assertOk()->assertJsonMissingPath('data.address')->assertJsonMissingPath('data.phone');
        $this->shift('pause')->assertOk();
        $this->op(2, 'claim')->assertConflict();
        $this->shift('ready')->assertOk();
        $this->op(2, 'claim')->assertOk();
        $this->op(2, 'release', ['note' => 'Xe hỏng'])->assertOk();
        $v = $d->fresh()->version;
        $staff = User::where('email', 'xem.fm01@freshmart.test')->firstOrFail()->branchUsers()->first();
        $staff->roles()->attach(DB::table('roles')->where('code', 'shipper')->value('id'));
        $this->ready('FM01', 'xem');
        $this->op(2, 'claim', ['version' => $v])->assertOk();
        $this->getJson('/api/v1/deliveries/2')->assertOk()->assertJsonStructure(['data' => ['address', 'phone']]);
        $this->withToken($token);
        $this->op(2, 'claim', ['version' => $v])->assertConflict();
        $this->getJson('/api/v1/deliveries/2')->assertNotFound();
    }

    public function test_cod_once_and_short_resolution(): void
    {
        $token = $this->pickup();
        $d = Delivery::find(2);
        $this->assertDatabaseHas('stock_reservations', ['status' => 'consumed', 'order_item_id' => $d->order->items->first()->id]);
        $body = ['version' => $d->version, 'key' => 'complete-once', 'delivery_otp' => Trip::code($d), 'collected_vnd' => $d->cod_expected_amount];
        $this->op(2, 'complete', ['delivery_otp' => 'bad'] + $body)->assertStatus(422);
        $this->op(2, 'complete', ['collected_vnd' => 1] + $body)->assertStatus(422);
        $this->op(2, 'complete', $body)->assertOk();
        unset($body['delivery_otp']);
        $this->op(2, 'complete', $body)->assertOk()->assertJsonPath('data.replayed', true);
        $this->postJson('/api/v1/shipper/shift', ['action' => 'sync', 'operation' => 'complete', 'delivery_id' => 2, 'key' => $body['key']])->assertOk();
        $this->assertDatabaseHas('shipper_audits', ['action' => 'sync', 'note' => 'delivery=2 op=complete recorded']);
        $this->assertCount(1, $d->codCollections);
        $c = $d->codCollections->first();
        $this->shift('end')->assertConflict();
        $this->login('quanly.fm01');
        $this->postJson('/api/v1/admin/cod-settlements', ['branch_id' => $d->order->branch_id, 'cod_collection_ids' => [$c->id], 'shipper_branch_user_id' => $c->collector_branch_user_id, 'received_amount' => 100])->assertSuccessful();
        $this->assertEquals(100, $c->settlementItem->allocated_received_amount);
        $this->assertSame('short', $c->fresh()->status);
        $this->login('quanly.fm02');
        $this->postJson('/api/v1/admin/deliveries/2/resolve', ['resolution' => 'ok'])->assertForbidden();
        $this->login('quanly.fm01');
        $this->postJson('/api/v1/admin/deliveries/2/resolve', ['resolution' => 'Bù thiếu theo biên bản'])->assertOk();
        $this->withToken($token);
        $this->shift('end')->assertOk();
        $this->getJson('/api/v1/deliveries')->assertUnauthorized();
    }

    public function test_return_and_retry(): void
    {
        $token = $this->pickup(3);
        $this->op(3, 'release', ['note' => 'x'])->assertConflict();
        $this->op(3, 'issues', ['reason' => 'unreachable', 'note' => 'Đã gọi'])->assertOk();
        $this->login('quanly.fm02');
        $this->op(3, 'retry', ['scheduled_at' => now()->addHour()->toIso8601String(), 'note' => 'Hẹn lại'])->assertOk();
        $this->withToken($token);
        $this->op(3, 'complete')->assertConflict();
        $this->login('quanly.fm02');
        $this->op(3, 'return', ['note' => 'Hoàn hàng'])->assertOk();
        $body = ['note' => 'Đủ hàng', 'checked' => true, 'restock' => true];
        $this->op(3, 'receive', $body)->assertOk();
        $this->op(3, 'receive', $body)->assertConflict();
        $this->assertSame('cancelled', Delivery::find(3)->order->status);
        $this->assertDatabaseHas('stock_reservations', ['status' => 'returned']);
    }

    public function test_photo_requires_manager(): void
    {
        Storage::fake('local');
        $this->pickup(4);
        $d = Delivery::find(4);
        $image = UploadedFile::fake()->createWithContent('qa.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/p9sAAAAASUVORK5CYII='));
        $this->op(4, 'complete', ['proof' => $image, 'collected_vnd' => $d->cod_expected_amount])->assertOk();
        $this->assertCount(0, $d->codCollections);
        $this->op(4, 'approve')->assertUnauthorized();
        $this->login('quanly.fm03');
        $this->get('/api/v1/admin/deliveries/4/proof')->assertOk();
        $this->op(4, 'approve')->assertOk();
        $this->assertSame('completed', $d->fresh()->order->status);
    }

    public function test_packed_offer_alert_and_prepaid(): void
    {
        $this->login('admin');
        $o = Order::find(2);
        $o->payments()->first()->update(['method' => 'gateway', 'status' => 'succeeded']);
        $o->delivery->update(['cod_expected_amount' => 0]);
        foreach (['confirmed', 'preparing'] as $status) {
            $this->postJson('/api/v1/admin/orders/2/status', compact('status'))->assertOk();
        }
        $this->postJson('/api/v1/admin/orders/2/pack')->assertOk();
        $this->travel(4)->minutes();
        $this->artisan('store:dispatch-alerts')->assertSuccessful();
        $this->artisan('store:dispatch-alerts')->assertSuccessful();
        $this->assertSame(1, $o->delivery->events()->where('event_type', 'overdue')->count());
        $token = $this->ready('FM02');
        $this->op(1, 'claim')->assertOk();
        $this->login('quanly.fm02');
        $this->op(1, 'handover', ['code' => $o->order_number, 'bags' => 1, 'sealed' => true])->assertOk();
        $this->login('khach');
        $code = $this->getJson('/api/v1/orders/2')->assertOk()->json('data.delivery.delivery_otp');
        $this->assertSame(Trip::code($o->delivery->fresh()), $code);
        $this->withToken($token);
        $this->op(1, 'complete', ['delivery_otp' => $code, 'collected_vnd' => 0])->assertOk();
        $this->assertCount(0, $o->delivery->codCollections);
    }

    public function test_expired_access_and_shift_cannot_fetch_jobs(): void
    {
        $s = $this->shipLogin();
        $this->shift('start')->assertOk();
        $this->travel(31)->minutes();
        $this->getJson('/api/v1/deliveries')->assertUnauthorized();
        $tokens = $this->postJson('/api/v1/shipper/refresh', ['refresh_token' => $s['refresh_token']])->assertOk()->json('data');
        $this->withToken($tokens['access_token'])->getJson('/api/v1/deliveries')->assertOk();
        DB::table('shipper_shifts')->update(['expires_at' => now()->subMinute()]);
        $this->getJson('/api/v1/deliveries')->assertForbidden();
        $this->travel(12)->hours();
        $this->postJson('/api/v1/shipper/refresh', ['refresh_token' => $tokens['refresh_token']])->assertUnprocessable();
    }

    public function test_wrong_branch_and_non_shipper_cannot_start_login(): void
    {
        foreach (['xem', 'quanly', 'shipper'] as $role) {
            $user = User::where('email', $role.'.fm01@freshmart.test')->firstOrFail();
            $password = Str::random(24);
            $user->update(['password_hash' => $password]);
            $this->postJson('/api/v1/shipper/challenge', ['email' => $user->email, 'password' => $password, 'branch' => $role === 'shipper' ? 'FM02' : 'FM01'])->assertForbidden();
        }
    }

    public function test_refresh_revocation_and_duty(): void
    {
        $s = $this->shipLogin();
        $this->getJson('/api/v1/deliveries')->assertForbidden();
        $this->postJson('/api/v1/shipper/device', ['platform' => 'ios', 'token' => 'test-device'])->assertOk();
        $refresh = ['refresh_token' => $s['refresh_token']];
        $this->postJson('/api/v1/auth/mobile/refresh', $refresh)->assertUnauthorized();
        $this->postJson('/api/v1/shipper/refresh', $refresh)->assertOk();
        $this->postJson('/api/v1/shipper/refresh', $refresh)->assertUnauthorized();
        $this->getJson('/api/v1/shipper/shift')->assertUnauthorized();
        $this->assertNotNull(DB::table('push_devices')->value('disabled_at'));
        $this->ready('FM02');
        User::where('email', 'shipper.fm02@freshmart.test')->update(['status' => 'inactive']);
        $this->getJson('/api/v1/deliveries')->assertForbidden();
        $this->assertDatabaseHas('shipper_audits', ['action' => 'access_blocked']);
    }

    public function test_review_cancellation_closes_the_active_assignment(): void
    {
        $d = $this->offer();
        $token = $this->ready();
        $this->op(2, 'claim')->assertOk();
        $version = $d->fresh()->version;
        $this->login('quanly.fm01');
        $this->postJson('/api/v1/admin/orders/'.$d->order_id.'/status', ['status' => 'cancelled', 'reason' => 'Khách hủy trước bàn giao'])->assertOk();
        $this->assertFalse($d->assignments()->whereNull('ended_at')->exists());
        $this->assertSame($version + 1, $d->fresh()->version);
        $this->assertTrue($d->events()->where('event_type', 'cancelled')->exists());
        $this->withToken($token);
        $this->shift('end')->assertOk();
    }

    public function test_review_dispatch_alone_cannot_approve_cod_shortage(): void
    {
        $role = Role::where('code', 'qa_xem')->firstOrFail();
        $role->permissions()->attach(DB::table('permissions')->where('code', 'admin.deliveries.assign')->value('id'));
        $this->login('xem.fm01');
        $this->postJson('/api/v1/admin/deliveries/2/resolve', ['resolution' => 'Biên bản'])->assertForbidden();
    }

    public function test_review_shipper_cannot_settle_own_cash_with_a_second_role(): void
    {
        $this->pickup();
        $d = Delivery::findOrFail(2);
        $this->op(2, 'complete', ['delivery_otp' => Trip::code($d), 'collected_vnd' => $d->cod_expected_amount])->assertOk();
        $cash = $d->codCollections()->firstOrFail();
        $cash->collectorBranchUser->roles()->attach(DB::table('roles')->where('code', 'qa_quanly')->value('id'));
        $this->login('shipper.fm01');
        $this->postJson('/api/v1/admin/cod-settlements', [
            'branch_id' => 1, 'shipper_branch_user_id' => $cash->collector_branch_user_id,
            'received_amount' => $cash->amount, 'cod_collection_ids' => [$cash->id],
        ])->assertForbidden();
        $this->assertSame('collected', $cash->fresh()->status);
        $this->login('quanly.fm01');
        $this->postJson('/api/v1/admin/cod-settlements', [
            'branch_id' => 1, 'shipper_branch_user_id' => $cash->collector_branch_user_id,
            'received_amount' => 0, 'cod_collection_ids' => [$cash->id],
        ])->assertSuccessful();
        $this->login('shipper.fm01');
        $this->postJson('/api/v1/admin/deliveries/2/resolve', ['resolution' => 'Biên bản'])->assertForbidden();
        $this->assertSame('short', $cash->fresh()->status);
    }

    public function test_review_retry_cannot_target_an_expired_shift(): void
    {
        $this->pickup();
        $this->op(2, 'issues', ['reason' => 'unreachable', 'note' => 'Đã gọi'])->assertOk();
        $this->login('quanly.fm01');
        $this->op(2, 'retry', ['scheduled_at' => now()->addDay()->toIso8601String(), 'note' => 'Sau ca'])->assertConflict();
        DB::table('shipper_shifts')->update(['expires_at' => now()->subMinute()]);
        $this->login('quanly.fm01');
        $this->op(2, 'retry', ['scheduled_at' => now()->addHour()->toIso8601String(), 'note' => 'Hẹn lại'])->assertConflict();
        $this->op(2, 'return', ['note' => 'Yêu cầu trả về'])->assertOk();
    }
}
