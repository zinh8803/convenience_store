<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\StoreSampleTestCase;

final class StoreAccessTest extends StoreSampleTestCase
{
    public function test_guest_customer_and_admin_boundaries(): void
    {
        $private = ['admin/orders', 'admin/sales-report', 'admin/payments', 'admin/audit-logs', 'cms/posts', 'cms/reports'];
        foreach ([...$private, 'me', 'auth/sessions', 'me/orders'] as $route) {
            $this->getJson('/api/v1/'.$route)->assertUnauthorized();
        }
        $this->login('khach');
        foreach ($private as $route) {
            $this->getJson('/api/v1/'.$route)->assertForbidden();
        }
        $this->postJson('/api/v1/admin/orders/2/status', ['status' => 'confirmed'])->assertForbidden();
        $this->assertDatabaseHas('orders', ['id' => 2, 'status' => 'pending']);
        $this->getJson('/api/v1/me')->assertOk()->assertHeader('Cache-Control', 'no-store, private')
            ->assertJsonMissingPath('data.password_hash')->assertJsonMissingPath('data.refresh_token');
        $this->login('admin');
        foreach ($private as $route) {
            $this->getJson('/api/v1/'.$route)->assertOk();
        }
    }

    public function test_another_customer_cannot_read_or_change_cart_order_or_address(): void
    {
        $this->login('khach');
        $id = $this->postJson('/api/v1/carts', ['branch_id' => 1])->assertCreated()->json('data.id');
        $owner = DB::table('customer_addresses')->where('id', 1)->first();
        User::create(['name' => 'Other', 'email' => 'other@freshmart.test', 'status' => 'active']);
        $this->login('other');
        $this->getJson('/api/v1/carts/'.$id)->assertForbidden();
        $this->postJson("/api/v1/carts/$id/quote", ['fulfillment_type' => 'pickup'])->assertForbidden();
        $this->putJson("/api/v1/carts/$id/items/1", ['quantity' => 1])->assertUnprocessable();
        $this->getJson('/api/v1/orders/2')->assertForbidden();
        $this->postJson('/api/v1/orders/2/cancel', ['reason' => 'Test'])->assertForbidden();
        $this->patchJson('/api/v1/me/addresses/1', ['address_line' => 'Changed'])->assertNotFound();
        $this->assertDatabaseHas('customer_addresses', ['id' => 1, 'address_line' => $owner->address_line]);
        $this->assertDatabaseHas('orders', ['id' => 2, 'status' => 'pending']);
        $this->assertDatabaseMissing('cart_items', ['cart_id' => $id]);
    }

    public function test_logout_expiration_and_disabled_account_end_access(): void
    {
        $this->login('khach');
        $this->postJson('/api/v1/auth/logout')->assertNoContent();
        $this->getJson('/api/v1/me')->assertUnauthorized();
        $this->login('khach');
        DB::table('auth_sessions')->whereNull('revoked_at')->update(['expires_at' => now()->subMinute()]);
        $this->getJson('/api/v1/me')->assertUnauthorized();
        $this->login('admin');
        User::where('email', 'admin@freshmart.test')->update(['status' => 'inactive']);
        $this->getJson('/api/v1/admin/orders')->assertUnauthorized();
    }

    public function test_catalog_detail_and_list_agree_and_queries_are_bounded(): void
    {
        DB::enableQueryLog();
        $list = $this->getJson('/api/v1/branches/1/skus')->assertOk()->json('data');
        $queries = count(DB::getQueryLog());
        DB::disableQueryLog();
        $this->assertCount(14, $list);
        $this->assertLessThan(30, $queries);
        foreach ($list as $sku) {
            $this->getJson('/api/v1/branches/1/skus/'.$sku['id'])->assertOk()
                ->assertJsonPath('data.available_qty', $sku['available_qty'])->assertJsonPath('data.price_vnd', $sku['price_vnd']);
        }
        DB::table('branch_products')->where('branch_id', 1)->where('variant_id', 1)->update(['is_active' => false]);
        $this->getJson('/api/v1/branches/1/skus/1')->assertNotFound();
        $this->getJson('/api/v1/branches/2/skus/1')->assertOk();
    }

    public function test_login_rate_limit_and_recovery(): void
    {
        $url = '/api/v1/auth/mobile/login';
        $credentials = ['email' => 'user@example.test', 'password' => Str::random(20)];
        for ($i = 0; $i < 10; $i++) {
            $this->postJson($url, $credentials)->assertUnprocessable();
        }
        $this->postJson($url, $credentials)->assertStatus(429)->assertHeader('Retry-After');
        $this->travel(61)->seconds();
        $this->postJson($url,$credentials)->assertUnprocessable();
    }
}
