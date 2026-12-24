<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Payment;
use App\Services\PartnerPayments as Partners;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class PartnerController extends Controller
{
    private function access(Request $r): array
    {
        $id = (int) $r->validate(['branch_id' => 'required|integer|min:1'])['branch_id'];
        $u = $r->user();
        $staff = $u->branchUsers()->onDuty()->where('branch_id', $id)->first();
        $admin = $u->globalRoles()->where('scope_type', 'global')->where('roles.code', 'chain_admin')->exists();
        $can = fn ($key) => $admin || ($staff && $staff->roles()->where('scope_type', 'branch')->whereHas('permissions', fn ($q) => $q->where('permissions.code', 'admin.'.$key))->exists());
        abort_unless($can('payments.events'), 403);
        Branch::where('status', 'active')->findOrFail($id);
        $manage = $can('payments.record') && $can('cod_settlements.store') && $can('refunds.store');

        return [$id, $u->id, $manage, $manage || $can('partners.reconcile')];
    }

    private function payments(int $branch)
    {
        return DB::table('payments as p')->join('orders as o', 'o.id', '=', 'p.order_id')->where('o.branch_id', $branch)->whereIn('p.provider', Partners::CHANNELS);
    }

    private function metrics(int $branch): array
    {
        $orders = DB::table('orders')->where('branch_id', $branch);
        $orderIds = (clone $orders)->select('id');
        $returns = DB::table('returns')->whereIn('order_id', $orderIds)
            ->whereNotNull('proof_path')->select('proof_path');
        $paths = DB::table('delivery_events as e')
            ->join('deliveries as d', 'd.id', '=', 'e.delivery_id')
            ->whereIn('d.order_id', $orderIds)->whereNotNull('e.proof_path')
            ->select('e.proof_path')->union($returns)->cursor();

        $proofs = $missing = 0;
        $disk = Storage::disk('local');
        foreach ($paths as $row) {
            $proofs++;
            if (! $disk->exists($row->proof_path)) {
                $missing++;
            }
        }

        return [
            'checked_at' => now()->toIso8601String(),
            'proofs' => $proofs,
            'missing' => $missing,
            'failed' => DB::table('outbox_events')->where('aggregate_type', 'order')
                ->whereIn('aggregate_id', $orderIds)->where('status', 'failed')->count(),
            'queue' => DB::table('outbox_events')->where('aggregate_type', 'order')
                ->whereIn('aggregate_id', $orderIds)->where('status', 'pending')
                ->where('available_at', '<=', now())->count(),
            'late' => $orders->whereIn('status', ['pending', 'confirmed', 'preparing'])
                ->where('updated_at', '<=', now()->subMinutes(15))->pluck('order_number'),
        ];
    }

    private function outstanding(int $branch, int $page): array
    {
        $paid = $this->payments($branch)->where('p.status', 'succeeded');
        $missing = static function (string $kind, string $reference) {
            return static fn ($query) => $query->selectRaw('1')->from('partner_entries as line')
                ->whereColumn('line.branch_id', 'o.branch_id')
                ->whereColumn('line.provider', 'p.provider')
                ->where('line.kind', $kind)
                ->whereColumn('line.reference', $reference)
                ->whereNotNull('line.batch_id');
        };
        $payments = (clone $paid)
            ->whereNotExists($missing('payment', 'p.provider_transaction_id'))
            ->select(['p.id', 'o.order_number', 'p.provider', 'p.provider_transaction_id as reference',
                'p.amount', 'p.paid_at as occurred_at'])->selectRaw("'payment' as kind");
        $refunds = $paid->join('refunds as r', 'r.payment_id', '=', 'p.id')
            ->where('r.status', 'succeeded')
            ->whereNotExists($missing('refund', 'r.provider_refund_id'))
            ->select(['r.id', 'o.order_number', 'p.provider', 'r.provider_refund_id as reference',
                'r.amount', 'r.completed_at as occurred_at'])->selectRaw("'refund' as kind");

        // Only include completed transactions. Event alerts are not settlement lines.
        $rows = DB::query()->fromSub($payments->unionAll($refunds), 'outstanding');
        $total = $rows->count();
        $pages = max(1, (int) ceil($total / 25));
        $page = min($pages, $page);

        return [
            'total' => $total,
            'page' => $page,
            'pages' => $pages,
            'items' => $rows->orderBy('occurred_at')->orderBy('kind')->orderBy('id')
                ->forPage($page, 25)->get(),
        ];
    }

    public function index(Request $r)
    {
        [$id,$actor,$manage,$reconcile] = $this->access($r);
        $key = 'partner-health:'.DB::connection()->getDatabaseName().':'.$id;
        try {
            $health = Cache::store(config('cache.partner_store'))->remember($key, 15, fn () => $this->metrics($id));
            $health['cache'] = true;
        } catch (\Throwable) {
            $health = $this->metrics($id);
            $health['cache'] = false;
        }
        $entries = DB::table('partner_entries as e')->leftJoin('users as u', 'u.id', '=', 'e.owner_id')->where('e.branch_id', $id)->select('e.*', 'u.name as owner');

        return response()->json(['data' => [
            'branch_id' => $id,
            'actor' => $actor,
            'manage' => $manage,
            'reconcile' => $reconcile,
            'sandbox' => Payment::simulatorEnabled(),
            'health' => $health,
            'outstanding' => $this->outstanding($id, max(1, $r->integer('page', 1))),
            'channels' => Partners::CHANNELS,
            'enabled' => Partners::enabled($id),
            'payments' => $this->payments($id)->latest('p.id')->limit(100)->get(['p.id', 'p.provider', 'p.amount', 'p.status', 'p.provider_transaction_id as reference', 'o.order_number', 'o.status as order_status']),
            'refunds' => $this->payments($id)->join('refunds as r', 'r.payment_id', '=', 'p.id')->orderByRaw("CASE WHEN r.status='pending' THEN 0 ELSE 1 END")->latest('r.id')->limit(100)->get(['r.id', 'r.payment_id', 'r.status', 'r.amount', 'r.provider_refund_id as reference', 'p.provider', 'r.requested_by']),
            'issues' => (clone $entries)->whereNotNull('e.issue')->whereNull('e.resolved_at')->latest('e.id')->get(),
            'entries' => $entries->latest('e.id')->limit(100)->get(),
            'batches' => DB::table('partner_batches')->where('branch_id', $id)->latest('id')->limit(50)->get()]]);
    }

    public function toggle(Request $r)
    {
        [$id,$actor,$manage] = $this->access($r);
        abort_unless($manage && Payment::simulatorEnabled(), 403);
        $data = $r->validate(['provider' => ['required', 'string', Rule::in(Partners::CHANNELS)], 'enabled' => 'required|boolean']);
        DB::table('partner_channels')->upsert([['branch_id' => $id, 'provider' => $data['provider'], 'enabled' => $data['enabled'], 'actor_id' => $actor, 'created_at' => now(), 'updated_at' => now()]], ['branch_id', 'provider'], ['enabled', 'actor_id', 'updated_at']);

        return response()->json(['data' => true]);
    }

    public function batch(Request $r)
    {
        [$id,$actor,,$reconcile] = $this->access($r);
        abort_unless($reconcile && Payment::simulatorEnabled(), 403);
        $d = $r->validate([
            'provider' => ['required', 'string', Rule::in(Partners::CHANNELS)],
            'code' => 'required|string|alpha_dash:ascii|max:60',
            'lines' => 'required|array|list|min:1|max:200',
            'lines.*' => 'array:kind,reference,amount,fee',
            'lines.*.kind' => 'required|string|in:payment,refund',
            'lines.*.reference' => 'required|string|max:80',
            'lines.*.amount' => 'required|integer|min:0|max:999999999999',
            'lines.*.fee' => 'required|integer|min:0|max:999999999999',
        ]);
        $lines = collect($d['lines'])->map(fn ($l) => ['kind' => $l['kind'], 'reference' => $l['reference'], 'amount' => (int) $l['amount'], 'fee' => (int) $l['fee']]);

        return DB::transaction(function () use ($lines, $d, $id, $actor) {
            Branch::lockForUpdate()->findOrFail($id);
            $provider = $d['provider'];
            $key = ['branch_id' => $id, 'provider' => $provider, 'code' => $d['code']];
            $digest = hash('sha256', $lines->toJson());
            $prior = DB::table('partner_batches')->where($key)->first();
            if ($prior) {
                abort_unless($digest === $prior->digest, 409);

                return response()->json(['data' => $prior->id]);
            }
            $net = $lines->sum(fn ($l) => ($l['kind'] === 'refund' ? -1 : 1) * $l['amount'] - $l['fee']);
            $batch = DB::table('partner_batches')->insertGetId($key + ['digest' => $digest, 'actor_id' => $actor, 'net' => $net, 'created_at' => now(), 'updated_at' => now()]);
            $paid = $this->payments($id)->where('p.provider', $provider)->where('p.status', 'succeeded');
            $amounts = [
                'payment' => (clone $paid)
                    ->whereIn('p.provider_transaction_id', $lines->where('kind', 'payment')->pluck('reference'))
                    ->pluck('p.amount', 'p.provider_transaction_id'),
                'refund' => $paid->join('refunds as r', 'r.payment_id', '=', 'p.id')
                    ->where('r.status', 'succeeded')
                    ->whereIn('r.provider_refund_id', $lines->where('kind', 'refund')->pluck('reference'))
                    ->pluck('r.amount', 'r.provider_refund_id'),
            ];
            foreach ($lines as $line) {
                ['kind' => $kind,'reference' => $reference,'amount' => $amount,'fee' => $fee] = $line;
                abort_if($fee > $amount, 422, 'Phí vượt số tiền.');
                abort_if(DB::table('partner_entries')->where(['branch_id' => $id, 'provider' => $provider, 'kind' => $kind, 'reference' => $reference])->exists(), 409, 'Trùng giao dịch trong lô.');
                $expected = $amounts[$kind]->get($reference);
                $issue = $expected === null ? 'missing' : ($expected == $amount ? null : ($amount > $expected ? 'over' : 'short'));
                Partners::record($id, $provider, $kind, $reference, $amount, $expected, $actor, $issue, $fee, $batch);
            }

            return response()->json(['data' => $batch]);
        });
    }

    public function resolve(Request $r, int $entry)
    {
        [$id,$actor,$manage,$reconcile] = $this->access($r);
        abort_unless($reconcile, 403);
        $note = $r->validate(['resolution' => 'nullable|string|min:3|max:255'])['resolution'] ?? null;
        $row = DB::table('partner_entries')->where('branch_id', $id)->where('id', $entry)->whereNotNull('issue')->whereNull('resolved_at');
        if (! $manage) {
            $row->where('owner_id', $actor);
        }
        if ($note !== null) {
            $issue = (clone $row)->first();
            abort_unless($issue, 409);
            if ($issue->issue === 'refund_required') {
                $payment = $this->payments($id)->where('p.provider', $issue->provider)
                    ->where('p.provider_transaction_id', $issue->reference)
                    ->where('p.status', 'succeeded')->first(['p.id', 'p.amount']);
                abort_unless($payment && (int) DB::table('refunds')->where('payment_id', $payment->id)
                    ->where('status', 'succeeded')->sum('amount') === (int) $payment->amount,
                    409, 'Chỉ đóng sai lệch sau khi hoàn thành công toàn bộ khoản thu muộn.');
            }
        }
        abort_unless($row->update(['owner_id' => $actor, 'resolution' => $note, 'resolved_at' => $note ? now() : null, 'updated_at' => now()]), 409);

        return response()->json(['data' => true]);
    }
}
