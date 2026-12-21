<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\AuthSession;
use App\Models\Branch;
use App\Models\BranchUser;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ReviewTest extends TestCase
{
    private const LOGIN = ['email' => 'shop@example.com', 'password' => 'test-password'];

    protected function setUp(): void
    {
        parent::setUp();
        if (! extension_loaded('pdo_sqlite')) {
            $this->markTestSkipped('Enable pdo_sqlite to run the isolated API integration tests.');
        }
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        $this->artisan('migrate')->assertSuccessful();
        User::create(['email' => self::LOGIN['email'], 'password_hash' => self::LOGIN['password'], 'name' => 'Shop', 'status' => 'active']);
    }

    public function test_cookie_login_and_staff_restrictions(): void
    {
        $login = $this->postJson('/api/v1/auth/web/login', self::LOGIN)->assertOk()->assertJsonMissingPath('data.refresh_token');
        $cookie = config('session.cookie');
        $this->withCookie($cookie, $login->getCookie($cookie)->getValue());
        Auth::forgetGuards();
        $this->get('/api/v1/me')->assertOk()->assertJsonPath('data.user_id', '1');
        $this->get('/api/v1/admin/orders')->assertForbidden();
        $this->get('/api/v1/cms/posts')->assertForbidden();
        AuthSession::query()->update(['revoked_at' => now()]);
        $this->get('/api/v1/me')->assertUnauthorized();
    }

    public function test_refresh_reuse_revokes_only_affected_session(): void
    {
        $url = '/api/v1/auth/mobile/';
        $first = $this->postJson($url.'login', self::LOGIN)->assertOk()->json('data');
        $other = $this->postJson($url.'login', self::LOGIN)->assertOk()->json('data');
        $body = ['refresh_token' => $first['refresh_token']];
        $new = $this->postJson($url.'refresh', $body)->assertOk()->json('data');
        $this->withToken($new['access_token'])->getJson('/api/v1/me')->assertOk();
        $this->postJson($url.'refresh', $body)->assertUnauthorized()->assertJsonPath('error.code', 'REFRESH_REUSED');
        $this->getJson('/api/v1/me')->assertUnauthorized();
        $this->assertDatabaseMissing('refresh_tokens', ['token_hash' => hash('sha256', $new['refresh_token']), 'revoked_at' => null]);
        $this->withToken($other['access_token'])->getJson('/api/v1/me')->assertOk();
    }

    private function seedOrders(): void
    {
        $login = $this->postJson('/api/v1/auth/mobile/login', self::LOGIN)->assertOk();
        $this->withToken($login->json('data.access_token'));
        $this->getJson('/api/v1/me')->assertOk();
        foreach ([1, 2] as $id) {
            Branch::forceCreate(['name' => "Branch $id", 'code' => "B$id", 'address' => 'Hanoi', 'timezone' => 'Asia/Ho_Chi_Minh', 'status' => 'active']);
            Order::forceCreate([
                'order_number' => "Order$id", 'branch_id' => $id, 'customer_id' => 1,
                'channel' => 'web', 'fulfillment_type' => 'pickup', 'status' => 'completed',
                'currency' => 'VND', 'subtotal' => 1000, 'grand_total' => 1000,
                'discount_total' => 0, 'tax_total' => 0, 'shipping_fee' => 0, 'placed_at' => now(),
            ]);
        }
    }

    public function test_branch_permissions_apply_without_query_filters_and_on_detail(): void
    {
        $this->seedOrders();
        $staff = BranchUser::forceCreate(['user_id' => 1, 'branch_id' => 1, 'joined_at' => now(), 'status' => 'active']);
        $role = Role::create(['code' => 'manager', 'name' => 'Manager', 'scope_type' => 'branch']);
        $staff->roles()->attach($role);
        foreach (['admin.orders.index', 'admin.orders.show'] as $code) {
            $role->permissions()->attach(Permission::create(['code' => $code, 'name' => $code]));
        }
        $this->getJson('/api/v1/admin/orders')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/v1/admin/orders/1')->assertOk();
        $this->getJson('/api/v1/admin/orders/2')->assertForbidden();
        $this->getJson('/api/v1/admin/orders?branch_id=2')->assertForbidden();
        $this->postJson('/api/v1/admin/orders/1/status')->assertForbidden();
    }

    public function test_pending_returns_count_towards_quantity_until_rejected(): void
    {
        $this->seedOrders();
        // The catalog is unrelated to this fixture.
        Schema::withoutForeignKeyConstraints(fn () => OrderItem::forceCreate([
            'order_id' => 1, 'variant_id' => 1, 'sku_snapshot' => 'SKU', 'name_snapshot' => 'Rice',
            'unit_snapshot' => 'box', 'quantity' => 1, 'unit_price' => 1000, 'discount_amount' => 0,
            'tax_amount' => 0, 'line_total' => 1000,
        ]));
        $body = ['order_id' => 1, 'reason' => 'Extra', 'items' => [['order_item_id' => 1, 'quantity' => 1]]];
        $this->postJson('/api/v1/returns', $body)->assertCreated();
        $this->postJson('/api/v1/returns', $body)->assertUnprocessable();
        $this->assertDatabaseCount('returns', 1);
        DB::table('returns')->update(['status' => 'rejected']);
        $this->postJson('/api/v1/returns', $body)->assertCreated();
    }
}
