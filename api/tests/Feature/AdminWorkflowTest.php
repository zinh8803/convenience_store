<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\StoreSampleTestCase;

final class AdminWorkflowTest extends StoreSampleTestCase
{
    private const INDEXES = [
        'admin/products', 'admin/categories', 'admin/brands', 'admin/units', 'admin/resources',
        'admin/membership-tiers', 'cms/categories', 'cms/banners', 'cms/pages', 'cms/reports',
        'cms/posts', 'cms/comments', 'admin/sales-report', 'admin/lot-alerts', 'admin/inventory/stock-counts',
        'admin/payments', 'admin/payment-events', 'admin/branch-users', 'admin/roles', 'admin/orders',
    ];

    private function create(string $path, array $data): int
    {
        $id = $this->postJson('/api/v1/'.$path, $data)->assertCreated()->json('data.id');
        $this->assertGreaterThan(0, (int) $id, $path);

        return (int) $id;
    }

    public function test_all_twenty_indexes_and_branch_staff_revocation(): void
    {
        $this->login('admin');
        foreach (self::INDEXES as $route) {
            $this->getJson('/api/v1/'.$route)->assertOk()->assertJsonStructure(['data']);
        }
        $permissions = [];
        foreach (['index', 'show', 'status'] as $action) {
            $code = 'admin.orders.'.$action;
            $permissions[] = $this->create('admin/permissions', ['code' => $code, 'name' => $code]);
        }
        $role = $this->create('admin/roles', ['name' => 'Order agent', 'code' => 'order_agent', 'scope_type' => 'branch']);
        $this->putJson("/api/v1/admin/roles/$role/permissions", ['permission_ids' => $permissions])->assertOk()->assertJsonCount(3, 'data.permissions');
        foreach ([1, 2, 3] as $branch) {
            $user = $this->create('admin/users', ['name' => 'Employee '.$branch, 'email' => "staff$branch@freshmart.test"]);
            $assignments[$branch] = ['user_id' => $user, 'branch_id' => $branch, 'employee_code' => "EMP$branch", 'role_ids' => [$role]];
            $this->create('admin/branch-users', $assignments[$branch]);
        }
        $this->postJson('/api/v1/admin/branch-users', array_replace($assignments[1], ['role_ids' => [1]]))->assertUnprocessable();
        foreach ([1, 2, 3] as $branch) {
            $this->login("staff$branch");
            $list = $this->getJson('/api/v1/admin/orders')->assertOk()->json('data');
            $this->assertCount($branch === 3 ? 0 : 1, $list);
            if ($branch !== 3) {
                $this->assertSame((string) $branch, $list[0]['branch_id']);
                $this->getJson("/api/v1/admin/orders/$branch")->assertOk();
            }
            $other = $branch === 1 ? 2 : 1;
            $this->getJson("/api/v1/admin/orders?branch_id=$other")->assertForbidden();
            $this->getJson("/api/v1/admin/orders/$other")->assertForbidden();
            $this->postJson("/api/v1/admin/orders/$other/status", ['status' => 'confirmed'])->assertForbidden();
            foreach (self::INDEXES as $route) {
                if ($route !== 'admin/orders') {
                    $this->getJson('/api/v1/'.$route)->assertForbidden();
                }
            }
            $this->postJson('/api/v1/admin/branch-users', $assignments[$other])->assertForbidden();
            $this->putJson("/api/v1/admin/roles/$role/permissions", ['permission_ids' => []])->assertForbidden();
            $this->postJson('/api/v1/admin/payments/1/record', [])->assertForbidden();
            $this->postJson('/api/v1/cms/posts', [])->assertForbidden();
            $this->postJson('/api/v1/admin/inventory/stock-counts', [])->assertForbidden();
        }
        $this->login('staff2');
        $this->postJson('/api/v1/admin/orders/2/status', ['status' => 'confirmed'])->assertOk();
        $this->login('admin');
        $this->create('admin/branch-users', $assignments[2] + ['status' => 'inactive']);
        $this->postJson('/api/v1/admin/branch-users', ['branch_id' => 2, 'user_id' => $assignments[2]['user_id'], 'role_ids' => [$role]])->assertCreated()->assertJsonPath('data.status', 'inactive')->assertJsonPath('data.employee_code', 'EMP2');
        $this->login('staff2');
        $this->getJson('/api/v1/admin/orders')->assertForbidden();
        $this->postJson('/api/v1/admin/orders/2/status', ['status' => 'preparing'])->assertForbidden();
        $this->assertDatabaseHas('orders', ['id' => 2, 'status' => 'confirmed']);
        $this->login('admin');
        $this->putJson("/api/v1/admin/roles/$role/permissions", ['permission_ids' => []])->assertOk();
        $this->login('staff1');
        $this->getJson('/api/v1/admin/orders')->assertForbidden();
    }

    public function test_catalog_and_tier_lifecycle(): void
    {
        $this->login('admin');
        $master = [
            'categories' => ['name' => 'Meals', 'slug' => 'qa-meals'],
            'brands' => ['name' => 'Farm', 'slug' => 'qa-farm'],
            'units' => ['code' => 'QA', 'name' => 'Lunchbox', 'allows_fraction' => false],
            'membership-tiers' => ['name' => 'Platinum', 'code' => 'QA', 'rank' => 4, 'minimum_qualified_spend' => 20000000],
        ];
        foreach ($master as $path => $data) {
            $ids[$path] = $this->create("admin/$path", $data);
            $this->postJson("/api/v1/admin/$path", $data)->assertUnprocessable();
            $this->getJson("/api/v1/admin/$path")->assertOk()->assertJsonFragment(['name' => $data['name']]);
        }
        $payload = ['name' => 'QA meal', 'slug' => 'qa-meal', 'status' => 'active', 'brand_id' => $ids['brands'], 'category_ids' => [$ids['categories']]];
        $product = $this->create('admin/products', $payload);
        $url = "/api/v1/admin/products/$product";
        $this->patchJson($url, array_replace($payload, ['name' => 'QA edited']))->assertOk()->assertJsonPath('data.name', 'QA edited');
        foreach (['001245', '001246'] as $index => $barcode) {
            $variant = $this->create("admin/products/$product/variants", ['name' => 'QA '.$index, 'sku' => 'QA-'.$index, 'barcode' => $barcode, 'unit_id' => $ids['units'], 'default_price' => 11000, 'track_lot' => false, 'track_expiry' => false, 'status' => 'active']);
            $this->putJson("/api/v1/admin/branches/1/variants/$variant", ['is_active' => true])->assertSuccessful();
            $this->getJson("/api/v1/branches/1/skus/$variant")->assertOk()->assertJsonPath('data.barcode', $barcode);
            $this->getJson("/api/v1/branches/2/skus/$variant")->assertNotFound();
        }
        $this->getJson($url)->assertJsonCount(2, 'data.variants');
        $this->patchJson($url, ['status' => 'inactive'])->assertOk();
        $this->getJson("/api/v1/branches/1/skus/$variant")->assertNotFound();
    }

    public function test_unsupported_writes_cannot_change_records(): void
    {
        $this->login('admin');
        foreach (self::INDEXES as $path) {
            if (in_array($path, ['admin/brands', 'admin/categories', 'admin/units', 'admin/membership-tiers'], true)) {
                continue;
            }
            if (! in_array($path, ['cms/categories', 'cms/banners'], true)) {
                $this->assertContains($this->deleteJson("/api/v1/$path/1")->status(), [404, 405]);
            }
            if (! in_array($path, ['admin/products', 'cms/posts', 'cms/pages', 'cms/categories', 'cms/banners'], true)) {
                $this->assertContains($this->patchJson("/api/v1/$path/1", ['name' => 'Other'])->status(), [404, 405]);
            }
        }
        foreach (['admin/orders', 'admin/sales-report', 'admin/lot-alerts', 'admin/payment-events', 'admin/payments', 'cms/comments', 'cms/reports'] as $path) {
            $this->assertContains($this->postJson("/api/v1/$path", [])->status(), [404, 405]);
        }
        $this->assertDatabaseCount('orders', 2);
    }

    public function test_cms_edit_visibility_and_removal(): void
    {
        $this->login('admin');
        $id = $this->create('cms/categories', ['name' => 'Latest', 'slug' => 'qa-latest']);
        $cat = "/api/v1/cms/categories/$id";
        $this->patchJson($cat, ['name' => 'Edited'])->assertOk()->assertJsonPath('data.name', 'Edited');
        $this->patchJson($cat, ['parent_id' => $id])->assertUnprocessable();
        $this->deleteJson($cat)->assertNoContent();
        $this->assertDatabaseMissing('post_categories', ['id' => $id]);
        $banner = $this->create('cms/banners', ['title' => 'Lunch', 'placement' => 'hero', 'branch_id' => 2, 'resource_id' => 1]);
        $url = "/api/v1/cms/banners/$banner";
        $this->patchJson($url, ['title' => 'Edited banner', 'resource_id' => 2])->assertOk()->assertJsonPath('data.resource_id', '2')->assertJsonPath('data.branch_id', '2');
        $this->getJson('/api/v1/home?branch_id=1')->assertJsonMissing(['title' => 'Edited banner']);
        $this->getJson('/api/v1/home?branch_id=2')->assertJsonFragment(['title' => 'Edited banner']);
        $this->patchJson($url, ['starts_at' => now()->addDay()->toISOString(), 'ends_at' => now()->toISOString()])->assertUnprocessable();
        $this->deleteJson($url)->assertNoContent();
        $this->getJson('/api/v1/home?branch_id=2')->assertJsonMissing(['title' => 'Edited banner']);
        $page = $this->create('cms/pages', ['title' => 'About', 'slug' => 'qa-about', 'content' => 'Hello', 'status' => 'draft']);
        $this->patchJson("/api/v1/cms/pages/$page", ['title' => 'FAQ', 'status' => 'published', 'published_at' => now()->subMinute()->toISOString()])->assertOk();
        $this->getJson('/api/v1/pages/qa-about')->assertOk()->assertJsonPath('data.title', 'FAQ');
        $this->patchJson("/api/v1/cms/pages/$page", ['status' => 'archived'])->assertOk();
        $this->getJson('/api/v1/pages/qa-about')->assertNotFound();
    }

    public function test_report_requires_visible_comment_and_cannot_resolve_missing_id(): void
    {
        $this->login('admin');
        $parent = $this->create('posts/1/comments', ['content' => 'Question']);
        $this->patchJson("/api/v1/cms/comments/$parent/moderate", ['status' => 'approved'])->assertOk();
        $child = $this->create('posts/1/comments', ['parent_id' => $parent, 'content' => 'Answer']);
        $this->patchJson("/api/v1/cms/comments/$child/moderate", ['status' => 'approved'])->assertOk();
        $this->patchJson("/api/v1/cms/comments/$parent/moderate", ['status' => 'hidden'])->assertOk();
        $this->postJson("/api/v1/comments/$child/report", ['reason' => 'Spam'])->assertNotFound();
        $this->postJson('/api/v1/cms/reports/999/resolve')->assertNotFound();
    }

    public function test_stock_variance_approval_and_duplicate_lines(): void
    {
        $this->login('admin');
        $line = ['variant_id' => 3, 'counted_qty' => 17];
        $path = 'admin/inventory/stock-counts';
        $id = $this->create($path, ['stock_location_id' => 1, 'items' => [$line]]);
        $url = "/api/v1/$path/$id/approve";
        $this->postJson($url)->assertForbidden();
        $user = User::where('email', 'khach@freshmart.test')->firstOrFail();
        $user->globalRoles()->attach(Role::where('code', 'chain_admin')->firstOrFail());
        $this->login('khach');
        $this->postJson($url)->assertOk()->assertJsonPath('data.status', 'completed');
        $this->assertDatabaseHas('inventory_balances', ['stock_location_id' => 1, 'variant_id' => 3, 'on_hand_qty' => 17]);
        $this->postJson($url)->assertUnprocessable();
        $this->postJson("/api/v1/$path", ['stock_location_id' => 1, 'items' => [$line, $line]])->assertUnprocessable();
        $this->postJson("/api/v1/$path", ['stock_location_id' => 1, 'items' => [['variant_id' => 3]]])->assertUnprocessable();
        $this->assertDatabaseCount('stock_counts', 1);
    }

    public function test_expiry_alerts_only_for_lots_with_remaining_stock(): void
    {
        $this->login('admin');
        DB::table('product_variants')->where('id', 3)->update(['track_lot' => true, 'track_expiry' => true]);
        $lot = $this->create('admin/inventory/lots', ['variant_id' => 3, 'lot_code' => 'QA-EARLY', 'expires_at' => now()->addDays(4)->toDateString()]);
        $this->getJson('/api/v1/admin/lot-alerts')->assertOk()->assertJsonMissing(['code' => 'QA-EARLY']);
        $this->create('admin/inventory/documents', ['branch_id' => 1, 'type' => 'receipt', 'status' => 'posted', 'items' => [['stock_location_id' => 1, 'variant_id' => 3, 'lot_id' => $lot, 'quantity' => 3, 'unit_cost' => 500]]]);
        $this->getJson('/api/v1/admin/lot-alerts')->assertJsonFragment(['code' => 'QA-EARLY']);
        $this->postJson('/api/v1/admin/inventory/stock-counts', ['stock_location_id' => 1, 'items' => [['variant_id' => 4, 'lot_id' => $lot, 'counted_qty' => 1]]])->assertUnprocessable();
    }

    public function test_payment_event_and_sales_reconciliation(): void
    {
        $this->login('khach');
        $cart = $this->create('carts', ['branch_id' => 1]);
        $this->putJson("/api/v1/carts/$cart/items/1", ['quantity' => 1])->assertOk();
        $order = $this->create('orders', ['cart_id' => $cart, 'fulfillment_type' => 'pickup', 'payment_method' => 'bank_transfer']);
        $this->login('admin');
        $payment = DB::table('payments')->where('order_id', $order)->first();
        $event = ['reference' => 'bank-qa', 'result' => 'success', 'amount' => 35000];
        $url = "/api/v1/admin/payments/$payment->id/record";
        $this->postJson($url, $event)->assertOk();
        $this->postJson($url, $event)->assertOk();
        $this->postJson($url, array_replace($event, ['amount' => 1]))->assertConflict();
        $this->getJson('/api/v1/admin/payment-events')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.status', 'processed');
        foreach (['confirmed', 'completed'] as $status) {
            $this->postJson("/api/v1/admin/orders/$order/status", compact('status'))->assertOk();
        }
        $this->postJson("/api/v1/admin/orders/$order/status", ['status' => 'cancelled'])->assertUnprocessable();
        $rows = collect($this->getJson('/api/v1/admin/sales-report')->assertOk()->json('data'))->keyBy('id');
        $this->assertEquals(84000, $rows[1]['gross']);
        $this->assertEquals(2, $rows[1]['orders_count']);
        $this->assertEquals(0, (int) $rows[2]['gross']);
    }

    public function test_future_assignment_and_mixed_branch_grants(): void
    {
        $this->login('admin');
        $user = $this->create('admin/users', ['name' => 'Mixed', 'email' => 'mixed@freshmart.test']);
        $read = $this->create('admin/permissions', ['code' => 'admin.orders.index', 'name' => 'View orders']);
        $write = $this->create('admin/permissions', ['code' => 'admin.orders.status', 'name' => 'Update orders']);
        $role = $this->create('admin/roles', ['code' => 'viewer', 'name' => 'View', 'scope_type' => 'branch', 'permission_ids' => [$read]]);
        $manager = $this->create('admin/roles', ['code' => 'manager', 'name' => 'Manage', 'scope_type' => 'branch', 'permission_ids' => [$read, $write]]);
        $this->create('admin/branch-users', ['branch_id' => 1, 'user_id' => $user, 'role_ids' => [$role]]);
        $this->create('admin/branch-users', ['branch_id' => 2, 'user_id' => $user, 'role_ids' => [$manager], 'joined_at' => now()->addDay()->toDateTimeString()]);
        $this->create('admin/branch-users', ['branch_id' => 2, 'user_id' => $user, 'role_ids' => [$manager]]);
        $this->login('mixed');
        $this->getJson('/api/v1/me')->assertJsonCount(1, 'data.branch_ids')->assertJsonPath('data.branch_grants.0.branch_id', '1')->assertJsonPath('data.branch_grants.0.permissions', ['admin.orders.index']);
        $this->getJson('/api/v1/admin/orders')->assertJsonCount(1, 'data');
        $this->postJson('/api/v1/admin/orders/2/status', ['status' => 'confirmed'])->assertForbidden();
        $this->travel(2)->days();
        $this->login('mixed');
        $this->getJson('/api/v1/admin/orders')->assertOk()->assertJsonCount(2, 'data');
        $this->postJson('/api/v1/admin/orders/1/status', ['status' => 'confirmed'])->assertForbidden();
        $this->postJson('/api/v1/admin/orders/2/status', ['status' => 'confirmed'])->assertOk();
    }

    public function test_used_category_cannot_be_deleted(): void
    {
        $this->login('admin');
        $this->deleteJson('/api/v1/cms/categories/1')->assertUnprocessable();
        $this->assertDatabaseHas('post_categories', ['id' => 1]);
        $this->assertDatabaseHas('posts', ['post_category_id' => 1]);
    }

    public function test_banner_edit_one_boundary_and_invisible_parent(): void
    {
        $this->login('admin');
        $this->patchJson('/api/v1/cms/banners/1', ['ends_at' => now()->subWeek()->toISOString()])->assertUnprocessable();
        $id = $this->create('posts/1/comments', ['content' => 'Hidden']);
        $this->postJson('/api/v1/posts/1/comments', ['content' => 'Reply', 'parent_id' => $id])->assertUnprocessable();
        $this->postJson('/api/v1/cms/reports/999/resolve')->assertNotFound();
    }

    public function test_master_data_patch_delete_duplicates_and_links(): void
    {
        $this->login('admin');
        $tier = $this->create('admin/membership-tiers', ['name' => 'Silver', 'code' => 'qa-silver', 'rank' => 10, 'minimum_qualified_spend' => 5]);
        DB::table('membership_history')->insert(['customer_id' => 1, 'to_tier_id' => $tier, 'reason' => 'QA', 'effective_at' => now(), 'created_at' => now()]);
        $this->deleteJson("/api/v1/admin/membership-tiers/$tier")->assertUnprocessable();
        foreach ([
            'categories' => ['slug' => 'qa-tree'],
            'brands' => ['slug' => 'qa-brand'],
            'units' => ['code' => 'QA-box', 'allows_fraction' => true],
            'membership-tiers' => ['code' => 'QA-club', 'rank' => 15, 'minimum_qualified_spend' => 1234],
        ] as $path => $values) {
            $url = "/api/v1/admin/$path";
            $id = $this->create("admin/$path", ['name' => 'First'] + $values);
            $this->patchJson("$url/$id", ['name' => 'Edited'] + $values)->assertOk()->assertJsonPath('data.name', 'Edited');
            $this->patchJson("$url/$id", ['name' => ''])->assertUnprocessable();
            $this->patchJson("$url/$id", ['name' => 'Second'])->assertOk();
            $field = isset($values['slug']) ? 'slug' : 'code';
            $this->patchJson("$url/$id", [$field => DB::table(str_replace('-', '_', $path))->where('id', 1)->value($field)])->assertUnprocessable();
            if ($path === 'categories') {
                $child = $this->create('admin/categories', ['name' => 'Child', 'slug' => 'qa-child', 'parent_id' => $id]);
                $this->patchJson("$url/$id", ['parent_id' => $child])->assertUnprocessable();
                $this->deleteJson("$url/$id")->assertUnprocessable();
                $this->patchJson("$url/$child", ['parent_id' => null])->assertOk();
                $this->deleteJson("$url/$child")->assertNoContent();
            }
            $this->deleteJson("$url/$id")->assertNoContent();
            $this->deleteJson("$url/$id")->assertNotFound();
            $this->assertDatabaseMissing(str_replace('-', '_', $path), ['id' => $id]);
        }
        foreach (['brands' => ['products', 'brand_id'], 'categories' => ['product_categories', 'category_id'], 'units' => ['product_variants', 'unit_id']] as $path => [$table,$key]) {
            $linked = DB::table($table)->whereNotNull($key)->value($key);
            $this->assertNotNull($linked);
            $this->deleteJson("/api/v1/admin/$path/$linked")->assertUnprocessable();
        }
    }

    private function grantBranch(string $name, int $branch, array $actions, ?int $user = null): int
    {
        $ids = [];
        foreach ($actions as $action) {
            $code = 'admin.'.$action;
            $ids[] = DB::table('permissions')->where('code', $code)->value('id') ?? $this->create('admin/permissions', compact('code') + ['name' => $code]);
        }
        $role = $this->create('admin/roles', ['scope_type' => 'branch', 'code' => $name, 'name' => $name, 'permission_ids' => $ids]);
        $user ??= $this->create('admin/users', ['name' => $name, 'email' => "$name@freshmart.test"]);
        $this->create('admin/branch-users', ['branch_id' => $branch, 'user_id' => $user, 'role_ids' => [$role]]);

        return $user;
    }

    public function test_inventory_payment_and_sales_scoped_to_each_assignment(): void
    {
        $this->login('khach');
        $cart = $this->create('carts', ['branch_id' => 1]);
        $this->putJson("/api/v1/carts/$cart/items/1", ['quantity' => 1])->assertOk();
        $order = $this->create('orders', ['cart_id' => $cart, 'fulfillment_type' => 'pickup', 'payment_method' => 'bank_transfer']);
        $payment = DB::table('payments')->where('order_id', $order)->value('id');
        $this->login('admin');
        $read = ['inventory.balances', 'inventory.alerts', 'inventory.stock_counts.index', 'inventory.documents.index', 'payments.index', 'payments.events', 'sales.report'];
        $root = '/api/v1/admin';
        $event = ['reference' => 'local-qa', 'amount' => 35000, 'result' => 'success'];
        $this->postJson("$root/payments/$payment/record", $event)->assertOk();
        DB::table('product_variants')->where('id', 3)->update(['track_lot' => true, 'track_expiry' => true]);
        foreach ([1, 2, 3] as $branch) {
            $this->grantBranch("reader$branch", $branch, $read);
            $lot = $this->create('admin/inventory/lots', ['variant_id' => 3, 'lot_code' => "LOT-$branch", 'expires_at' => now()->addDay()->toDateString()]);
            $this->create('admin/inventory/documents', ['branch_id' => $branch, 'type' => 'receipt', 'status' => 'posted', 'items' => [['stock_location_id' => $branch, 'variant_id' => 3, 'lot_id' => $lot, 'quantity' => 1]]]);
            $counts[$branch] = $this->create('admin/inventory/stock-counts', ['stock_location_id' => $branch, 'items' => [['variant_id' => 1, 'counted_qty' => 12]]]);
        }
        foreach ([1, 2, 3] as $branch) {
            $this->login("reader$branch");
            $other = $branch % 3 + 1;
            foreach (['inventory/balances', 'inventory/stock-counts', 'inventory/documents', 'lot-alerts', 'payments', 'payment-events', 'sales-report'] as $path) {
                $rows = $this->getJson("$root/$path")->assertOk()->json('data');
                if (! in_array($path, ['payments', 'payment-events'])) {
                    $this->assertNotEmpty($rows, $path);
                }
                foreach ($rows as $row) {
                    $this->assertEquals($branch, $path === 'sales-report' ? $row['id'] : ($row['branch_id'] ?? $row['stock_location']['branch_id']), $path);
                }
                $this->getJson("$root/$path?branch_id=$other")->assertForbidden();
            }
            $this->getJson("$root/payment-events")->assertJsonCount($branch === 1 ? 1 : 0, 'data');
            $this->getJson("$root/lot-alerts")->assertJsonCount(1, 'data')->assertJsonPath('data.0.code', "LOT-$branch");
            $this->getJson("$root/inventory/balances?stock_location_id=$other")->assertForbidden();
            $this->postJson("$root/inventory/stock-counts/$counts[$branch]/approve")->assertForbidden();
            $this->postJson("$root/payments/$payment/record", $event)->assertForbidden();
            $this->postJson("$root/refunds", ['payment_id' => $payment])->assertForbidden();
            foreach (['brands', 'categories', 'units', 'membership-tiers'] as $path) {
                $this->deleteJson("$root/$path/1")->assertForbidden();
                $this->patchJson("$root/$path/1", ['name' => 'Edit'])->assertForbidden();
            }
        }
    }

    public function test_mixed_branch_writes_require_independent_grants(): void
    {
        $this->login('khach');
        $cart = $this->create('carts', ['branch_id' => 1]);
        $this->putJson("/api/v1/carts/$cart/items/1", ['quantity' => 1])->assertOk();
        $order = $this->create('orders', ['cart_id' => $cart, 'fulfillment_type' => 'pickup', 'payment_method' => 'bank_transfer']);
        $payment = DB::table('payments')->where('order_id', $order)->value('id');
        $other = DB::table('payments')->join('orders', 'orders.id', '=', 'payments.order_id')->where('orders.branch_id', 2)->value('payments.id');
        $this->assertNotNull($other);
        $this->login('admin');
        $root = '/api/v1/admin';
        $stock = "$root/inventory";
        $items = [['variant_id' => 3, 'counted_qty' => 16]];
        foreach ([1, 2] as $branch) {
            $counts[$branch] = $this->create('admin/inventory/stock-counts', ['stock_location_id' => $branch, 'items' => $items]);
        }
        $write = ['inventory.stock_counts.approve', 'inventory.stock_counts.store', 'inventory.documents.store', 'inventory.documents.post', 'inventory.transfers.store', 'payments.record', 'refunds.store', 'sales.report'];
        $user = $this->grantBranch('operator', 1, $write);
        $this->grantBranch('viewer', 2, ['sales.report', 'payments.index', 'inventory.documents.store'], $user);
        $this->login('operator');
        $this->getJson("$root/sales-report")->assertJsonCount(2, 'data');
        $this->getJson("$root/sales-report?branch_id=2")->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', 2);
        $this->getJson("$root/sales-report?branch_id=3")->assertForbidden();
        $this->postJson("$stock/stock-counts/$counts[2]/approve")->assertForbidden();
        $this->postJson("$stock/stock-counts/$counts[1]/approve")->assertOk();
        $this->postJson("$stock/stock-counts", ['stock_location_id' => 2, 'items' => $items])->assertForbidden();
        $this->postJson("$stock/stock-counts", ['stock_location_id' => 1, 'items' => $items])->assertCreated();
        $this->postJson("$stock/transfers", ['from_location_id' => 1, 'to_location_id' => 2])->assertForbidden();
        $doc = ['type' => 'receipt', 'branch_id' => 1, 'items' => [['stock_location_id' => 2, 'variant_id' => 3, 'quantity' => 2]]];
        $this->postJson("$stock/documents", $doc)->assertUnprocessable();
        $doc['branch_id'] = 2;
        $this->postJson("$stock/documents", $doc + ['status' => 'posted'])->assertForbidden();
        $draft = $this->create('admin/inventory/documents', $doc);
        $this->postJson("$stock/documents/$draft/post")->assertForbidden();
        $doc['branch_id'] = 1;
        $doc['items'][0]['stock_location_id'] = 1;
        $draft = $this->create('admin/inventory/documents', $doc);
        $this->postJson("$stock/documents/$draft/post")->assertOk();
        $event = ['reference' => 'branch-pay', 'amount' => 35000, 'result' => 'success'];
        $this->postJson("$root/payments/$other/record", $event)->assertForbidden();
        $this->postJson("$root/refunds", ['payment_id' => $other, 'amount' => 35000, 'reason' => 'wrong'])->assertForbidden();
        $this->postJson("$root/payments/$payment/record", $event)->assertOk()->assertJsonPath('data.result', 'processed');
        $this->login('admin');
        $this->postJson("$root/orders/$order/status",['status' => 'cancelled'])->assertOk();
        $this->login('operator');
        $this->postJson("$root/refunds",['payment_id' => $payment, 'amount' => 35000, 'reason' => 'cancelled'])->assertSuccessful();
    }
}
