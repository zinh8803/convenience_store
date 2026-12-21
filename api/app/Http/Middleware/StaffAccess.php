<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\Order;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class StaffAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $action = $request->route()->getName();
        $permission = fn ($query) => $query->where('permissions.code', $action);
        $global = $user->globalRoles()->where('scope_type', 'global')
            ->where(fn ($q) => $q->where('roles.code', 'chain_admin')->orWhereHas('permissions', $permission));
        if ($global->exists()) {
            return $next($request);
        }

        // Deny branch roles on operations without a resource-level scope.
        abort_unless(in_array($action, ['admin.orders.index', 'admin.orders.show', 'admin.orders.status'], true), 403);
        $branches = $user->branchUsers()->where('status', 'active')->whereNull('left_at')
            ->whereHas('roles', fn ($q) => $q->where('scope_type', 'branch')->whereHas('permissions', $permission))
            ->pluck('branch_id')->all();
        abort_if(! $branches, 403);
        if ($request->filled('branch_id')) {
            abort_unless(in_array($request->integer('branch_id'), $branches, true), 403);
        }
        $id = $request->route('id');
        if ($id !== null) {
            abort_unless(Order::whereIn('branch_id', $branches)->whereKey($id)->exists(), 403);
        }
        $request->attributes->set('allowed_branches', $branches);

        return $next($request);
    }
}
