<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\Admin\ProcurementAndInventoryService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\StoreSampleTestCase;

final class PrFiveRegressionTest extends StoreSampleTestCase
{
    public function test_unavailable_gateways_do_not_consume_cart_or_stock(): void
    {
        $this->login('khach');
        $cart = $this->postJson('/api/v1/carts', ['branch_id' => 1])->json('data.id');
        $this->putJson("/api/v1/carts/$cart/items/1", ['quantity' => 1])->assertOk();
        $body = ['cart_id' => $cart, 'fulfillment_type' => 'pickup', 'payment_method' => 'gateway'];
        $this->postJson('/api/v1/orders', $body)->assertUnprocessable();
        $this->postJson('/api/v1/orders', $body + ['payment_provider' => 'unknown'])->assertUnprocessable();
        $this->app->detectEnvironment(fn () => 'production');
        try {
            $this->postJson('/api/v1/orders', $body + ['payment_provider' => 'local_simulator'])->assertUnprocessable();
            $this->getJson('/api/v1/branches')->assertJsonPath('data.0.simulator_enabled', false);
        } finally {
            $this->app->detectEnvironment(fn () => 'testing');
        }
        $this->assertDatabaseCount('orders', 2);
        $this->getJson('/api/v1/branches')->assertJsonPath('data.0.simulator_enabled', true);
        $this->postJson('/api/v1/orders', $body + ['payment_provider' => 'local_simulator'])->assertCreated();
    }

    public function test_return_quantity_respects_unit_precision(): void
    {
        $this->login('khach');
        $input = ['order_id' => 1, 'reason' => 'Test', 'items' => [['order_item_id' => 1, 'quantity' => '0.5']]];
        $this->postJson('/api/v1/returns', $input)->assertUnprocessable();
        $this->assertDatabaseCount('returns', 0);
        $variant = DB::table('order_items')->where('id', 1)->value('variant_id');
        $unit = DB::table('product_variants')->where('id', $variant)->value('unit_id');
        DB::table('units')->where('id', $unit)->update(['allows_fraction' => true]);
        $this->getJson('/api/v1/orders/1')->assertJsonPath('data.items.0.allows_fraction', true);
        $this->postJson('/api/v1/returns', $input)->assertCreated();
    }

    public function test_lot_minimum_shelf_life_uses_branch_midnight(): void
    {
        $this->travelTo(Carbon::parse('2026-12-23 22:59:00', 'Asia/Ho_Chi_Minh')->utc());
        DB::table('product_variants')->where('id', 3)->update(['track_lot' => true, 'track_expiry' => true]);
        DB::table('inventory_balances')->where('variant_id', 3)->where('stock_location_id', 1)->update(['on_hand_qty' => 0]);
        $stock = app(ProcurementAndInventoryService::class);
        $lot = $stock->upsertLot(['variant_id' => 3, 'lot_code' => 'LOCAL', 'expires_at' => '2026-12-23']);
        $stock->createInventoryDocument(['type' => 'receipt', 'branch_id' => 1, 'status' => 'posted', 'items' => [['stock_location_id' => 1, 'variant_id' => 3, 'lot_id' => $lot->id, 'quantity' => 2, 'unit_cost' => 1000]]], 1);
        $this->assertEquals(2, $this->getJson('/api/v1/branches/1/skus/3')->json('data.available_qty'));
        $this->travel(2)->minutes();
        $this->assertEquals(0, $this->getJson('/api/v1/branches/1/skus/3')->json('data.available_qty'));
        $this->login('khach');
        $cart = $this->postJson('/api/v1/carts', ['branch_id' => 1])->json('data.id');
        $this->putJson("/api/v1/carts/$cart/items/3", ['quantity' => 1])->assertOk();
        $this->postJson('/api/v1/orders', ['cart_id' => $cart, 'fulfillment_type' => 'pickup', 'payment_method' => 'cod'])->assertUnprocessable();
    }

    public function test_expired_checkout_key_can_be_reused_only_after_expiry(): void
    {
        $this->login('khach');
        $this->withHeader('Idempotency-Key', 'reusable');
        $place = function () {
            $cart = $this->postJson('/api/v1/carts', ['branch_id' => 1])->assertCreated()->json('data.id');
            $this->putJson("/api/v1/carts/$cart/items/1", ['quantity' => 1])->assertOk();

            return ['cart_id' => $cart, 'fulfillment_type' => 'pickup', 'payment_method' => 'cod'];
        };
        $first = $place();
        $this->withHeader('Idempotency-Key', str_repeat('x', 121))->postJson('/api/v1/orders', $first)->assertUnprocessable();
        $this->withHeader('Idempotency-Key', 'reusable');
        $original = $this->postJson('/api/v1/orders', $first)->assertCreated()->json('data.id');
        $second = $place();
        $this->postJson('/api/v1/orders', $second)->assertConflict();
        DB::table('idempotency_records')->where('idempotency_key', 'reusable')->update(['expires_at' => now()->subMinute()]);
        $this->getJson('/api/v1/orders/lookup')->assertNotFound();
        $id = $this->postJson('/api/v1/orders', $second)->assertCreated()->json('data.id');
        $this->assertNotSame($original, $id);
        $this->postJson('/api/v1/orders', $second)->assertCreated()->assertJsonPath('data.id',$id);
        $this->assertDatabaseCount('orders',4);
    }
}
