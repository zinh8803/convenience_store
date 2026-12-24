<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\Delivery;
use App\Models\InventoryDocument;
use App\Models\Order;
use App\Models\Post;
use App\Models\StockCount;
use App\Models\StockLocation;
use App\Models\StockTransfer;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class StaffAccess
{
    public const BRANCH_ACTIONS = [
        'admin.deliveries.assign', 'admin.cod_settlements.store',
        'admin.orders.index', 'admin.orders.show', 'admin.orders.status',
        'admin.sales.report', 'admin.payments.index', 'admin.payments.record',
        'admin.payments.events', 'admin.partners.reconcile', 'admin.refunds.store',
        'admin.inventory.alerts', 'admin.inventory.balances',
        'admin.inventory.stock_counts.index', 'admin.inventory.stock_counts.store', 'admin.inventory.stock_counts.approve',
        'admin.inventory.documents.index', 'admin.inventory.documents.store', 'admin.inventory.documents.post',
        'admin.inventory.transfers.index', 'admin.inventory.transfers.store',
        'admin.inventory.transfers.dispatch', 'admin.inventory.transfers.receive', 'admin.inventory.transfers.cancel', 'admin.inventory.transfers.resolve',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $action = $request->route()->getName();
        if ($action === 'admin.inventory.transfers.locations') {
            $action = 'admin.inventory.transfers.store';
        }
        // Resolving a shortage requires both dispatch and cash permissions at this order's branch.
        if ($action === 'admin.deliveries.resolve') {
            $cash = fn ($q) => $q->where('permissions.code', 'admin.cod_settlements.store');
            $globalCash = $user->globalRoles()->where('scope_type', 'global')
                ->where(fn ($q) => $q->where('roles.code', 'chain_admin')->orWhereHas('permissions', $cash))->exists();
            if (! $globalCash) {
                $branches = $user->branchUsers()->onDuty()->whereHas('roles', fn ($q) => $q->where('scope_type', 'branch')->whereHas('permissions', $cash))->pluck('branch_id');
                abort_unless(Delivery::whereKey($request->route('deliveryId'))
                    ->whereHas('order', fn ($q) => $q->whereIn('branch_id', $branches))->exists(), 403);
            }
        }
        $action = match ($action) {
            'admin.deliveries.manage','admin.deliveries.proof','admin.deliveries.resolve','admin.deliveries.staff' => 'admin.deliveries.assign',
            'admin.orders.answer','admin.orders.pack' => 'admin.orders.status',
            'admin.returns.proof' => 'admin.returns.index',
            'admin.branches.variants.history' => 'admin.branches.variants.prices',
            default => $action,
        };
        // Editing an already public article cannot bypass the publish grant.
        if (in_array($action, ['cms.posts.store', 'cms.posts.update'], true)
            && ($request->input('status') === 'published' || ($action === 'cms.posts.update' && Post::whereKey($request->route('id'))->where('status', 'published')->exists()))) {
            abort_unless($user->globalRoles()->where('scope_type', 'global')->where(fn ($q) => $q->where('roles.code', 'chain_admin')->orWhereHas('permissions', fn ($p) => $p->where('permissions.code', 'cms.posts.publish')))->exists(), 403);
        }
        $permission = fn ($query) => $query->where('permissions.code', $action);
        $global = $user->globalRoles()->where('scope_type', 'global')
            ->where(fn ($q) => $q->where('roles.code', 'chain_admin')->orWhereHas('permissions', $permission));
        if ($request->isMethod('GET') && in_array($action, self::BRANCH_ACTIONS, true) && $request->filled('branch_id')) {
            $request->validate(['branch_id' => 'integer|min:1']);
            $request->attributes->set('allowed_branches', [$request->integer('branch_id')]);
        }
        if ($action === 'admin.inventory.documents.store' && $request->input('status') === 'posted') {
            $post = 'admin.inventory.documents.post';
            $canPost = fn ($q) => $q->where('permissions.code', $post);
            abort_unless($user->globalRoles()->where('scope_type', 'global')
                ->where(fn ($q) => $q->where('roles.code', 'chain_admin')->orWhereHas('permissions', $canPost))->exists()
                || $user->branchUsers()->onDuty()->where('branch_id', $request->integer('branch_id'))
                    ->whereHas('roles', fn ($q) => $q->where('scope_type', 'branch')->whereHas('permissions', $canPost))->exists(), 403);
        }
        if ($global->exists()) {
            return $next($request);
        }

        if ($action === 'admin.deliveries.index') {
            $ids = $user->branchUsers()->onDuty()
                ->whereHas('roles', fn ($q) => $q->where('roles.code', 'shipper'))->pluck('id');
            $dispatch = $user->branchUsers()->onDuty()->whereHas('roles', fn ($q) => $q->where('scope_type', 'branch')->whereHas('permissions', fn ($p) => $p->where('permissions.code', 'admin.deliveries.assign')))->pluck('branch_id');
            abort_if($ids->isEmpty() && $dispatch->isEmpty(), 403);
            $request->attributes->set('dispatch_branches', $dispatch);
            $request->attributes->set('assigned_staff', $ids);

            return $next($request);
        }

        // Deny branch roles on operations without a resource-level scope.
        abort_unless(in_array($action, self::BRANCH_ACTIONS, true), 403);
        $branches = $user->branchUsers()->onDuty()
            ->whereHas('roles', fn ($q) => $q->where('scope_type', 'branch')->whereHas('permissions', $permission))
            ->pluck('branch_id')->all();
        abort_if(! $branches, 403);
        if ($request->filled('branch_id')) {
            abort_unless(in_array($request->integer('branch_id'), $branches, true), 403);
        }
        if ($action === 'admin.deliveries.assign' && $request->route('deliveryId') !== null) {
            abort_unless(Delivery::whereKey($request->route('deliveryId'))->whereHas('order', fn ($q) => $q->whereIn('branch_id', $branches))->exists(), 403);
        }
        $id = $request->route('id');
        $location = fn ($q) => $q->whereIn('branch_id', $branches);
        if ($request->filled('stock_location_id')) {
            abort_unless(StockLocation::whereIn('branch_id', $branches)->whereKey($request->integer('stock_location_id'))->exists(), 403);
        }
        if ($action === 'admin.inventory.transfers.store' && $request->isMethod('POST')) {
            foreach (['from_location_id', 'to_location_id'] as $key) {
                abort_unless(StockLocation::whereIn('branch_id', $branches)->whereKey($request->integer($key))->exists(), 403);
            }
        }
        if ($action === 'admin.inventory.documents.store') {
            abort_unless(in_array($request->integer('branch_id'), $branches, true), 403);
        }
        if (in_array($action, ['admin.payments.record', 'admin.refunds.store'], true)) {
            $paymentId = $id ?? $request->integer('payment_id');
            abort_unless(DB::table('payments as p')->join('orders as o', 'o.id', '=', 'p.order_id')
                ->where('p.id', $paymentId)->whereIn('o.branch_id', $branches)->exists(), 403);
        } elseif ($action === 'admin.inventory.stock_counts.approve') {
            abort_unless(StockCount::whereKey($id)->whereHas('stockLocation', $location)->exists(), 403);
        } elseif ($action === 'admin.inventory.documents.post') {
            abort_unless(InventoryDocument::whereKey($id)->whereIn('branch_id', $branches)
                ->whereDoesntHave('items.stockLocation', fn ($q) => $q->whereNotIn('branch_id', $branches))->exists(), 403);
        } elseif ($id !== null && str_starts_with($action, 'admin.inventory.transfers.')) {
            $side = $action === 'admin.inventory.transfers.receive' ? 'toLocation' : 'fromLocation';
            abort_unless(StockTransfer::whereKey($id)->whereHas($side, $location)->exists(), 403);
        } elseif ($id !== null) {
            abort_unless(Order::whereIn('branch_id', $branches)->whereKey($id)->exists(), 403);
        }
        if (! $request->attributes->has('allowed_branches')) {
            $request->attributes->set('allowed_branches', $branches);
        }

        return $next($request);
    }
}
