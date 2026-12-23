<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\BranchSetting;
use App\Models\BranchUser;
use App\Models\PromotionTimeWindow;
use App\Models\Role;
use App\Models\User;
use App\Services\Admin\ProcurementAndInventoryService;
use App\Services\Admin\PromotionAndCrmService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\StoreSampleTestCase;

class PhaseOneTest extends StoreSampleTestCase
{
    public function test_revisions_reporting_and_branch_banner(): void
    {
        $this->login('admin');
        $url = '/api/v1/cms/posts/1';
        $title = DB::table('posts')->where('id', 1)->value('title');
        $this->patchJson($url, ['title' => 'Updated title'])->assertOk();
        $revision = $this->getJson($url.'/revisions')->assertOk()->json('data.0.id');
        $this->postJson($url.'/revisions/'.$revision.'/restore')->assertOk()->assertJsonPath('data.title', $title)->assertJsonPath('data.status', 'draft');
        $this->postJson($url.'/publish')->assertOk();
        $comment = $this->postJson('/api/v1/posts/1/comments', ['content' => 'Review this'])->assertCreated()->json('data.id');
        $this->patchJson("/api/v1/cms/comments/$comment/moderate", ['status' => 'approved'])->assertOk();
        $this->postJson("/api/v1/comments/$comment/report", ['reason' => 'Spam'])->assertOk();
        $id = $this->getJson('/api/v1/cms/reports')->assertOk()->json('data.0.id');
        $this->postJson("/api/v1/cms/reports/$id/resolve")->assertOk();
        $this->getJson('/api/v1/cms/reports')->assertJsonCount(0, 'data');
        $this->patchJson('/api/v1/cms/banners/1', ['branch_id' => 1])->assertOk();
        $this->getJson('/api/v1/home?branch_id=2')->assertJsonCount(0, 'data.banners');
        $this->getJson('/api/v1/home?branch_id=1')->assertJsonCount(1, 'data.banners');
    }

    public function test_points_payment_and_partial_refund(): void
    {
        $this->login('khach');
        $id = $this->postJson('/api/v1/carts', ['branch_id' => 1])->json('data.id');
        $this->putJson("/api/v1/carts/$id/items/1", ['quantity' => 2, 'version' => 1, 'note' => 'No sauce'])->assertOk()->assertJsonPath('data.version', 2);
        $body = ['cart_id' => $id, 'version' => 2, 'points' => 10, 'fulfillment_type' => 'pickup', 'payment_method' => 'gateway', 'payment_provider' => 'local_simulator'];
        $this->postJson("/api/v1/carts/$id/quote", array_replace($body, ['points' => 29]))->assertUnprocessable();
        $this->postJson('/api/v1/orders', $body)->assertUnprocessable();
        $body['otp'] = $this->postJson('/api/v1/me/points/challenge', $body)->assertOk()->json('data.local_code');
        $order = $this->postJson('/api/v1/orders', $body)->assertCreated()->assertJsonPath('data.total_vnd', 65000)
            ->assertJsonPath('data.items.0.note', 'No sauce')->json('data');
        $this->assertDatabaseHas('loyalty_accounts', ['reserved_points' => 10]);
        $this->login('admin');
        $payment = DB::table('payments')->where('order_id', $order['id'])->first();
        $url = "/api/v1/admin/payments/$payment->id/record";
        $event = ['reference' => 'qa-1', 'result' => 'success', 'amount' => 65000];
        $this->postJson($url, array_replace($event, ['amount' => 3, 'reference' => 'wrong']))->assertJsonPath('data.result', 'mismatch');
        $this->postJson($url, $event)->assertOk()->assertJsonPath('data.result', 'processed');
        $this->postJson($url, $event)->assertOk();
        $this->assertDatabaseCount('payment_events', 2);
        foreach (['confirmed', 'completed'] as $status) {
            $this->postJson('/api/v1/admin/orders/'.$order['id'].'/status', compact('status'))->assertOk();
        }
        $this->assertDatabaseHas('loyalty_accounts', ['reserved_points' => 0, 'points_balance' => 91]);
        $this->login('khach');
        $return = $this->postJson('/api/v1/returns', ['order_id' => $order['id'], 'reason' => 'Extra', 'items' => [['order_item_id' => $order['items'][0]['id'], 'quantity' => 1]]])->assertCreated()->json('data.id');
        $this->login('admin');
        $this->postJson("/api/v1/admin/returns/$return/approve")->assertOk();
        $refund = ['payment_id' => $payment->id, 'return_id' => $return, 'amount' => 32500, 'reason' => 'Extra'];
        $this->postJson('/api/v1/admin/refunds', $refund)->assertCreated();
        $this->postJson('/api/v1/admin/refunds', $refund)->assertUnprocessable();
        $this->assertDatabaseHas('loyalty_accounts', ['reserved_points' => 0, 'points_balance' => 95]);
    }

    public function test_assigned_delivery_proof_cod_and_settlement(): void
    {
        Storage::fake('local');
        $user = User::create(['name' => 'Courier', 'email' => 'shipper@freshmart.test', 'status' => 'active']);
        $staff = BranchUser::create(['branch_id' => 2, 'user_id' => $user->id, 'status' => 'active', 'joined_at' => now()]);
        $staff->roles()->attach(Role::create(['code' => 'shipper', 'name' => 'Courier', 'scope_type' => 'branch']));
        $this->login('admin');
        $this->postJson('/api/v1/admin/orders/2/status', ['status' => 'confirmed'])->assertOk();
        $this->postJson('/api/v1/admin/deliveries/1/assign', ['branch_user_id' => $staff->id])->assertOk();
        $url = '/api/v1/me/deliveries/1/event';
        $this->postJson($url, ['event' => 'picked_up'])->assertForbidden();
        $this->login('shipper');
        $this->getJson('/api/v1/admin/deliveries')->assertOk()->assertJsonCount(1, 'data');
        $this->postJson($url, ['event' => 'picked_up'])->assertOk();
        $this->postJson($url, ['event' => 'failed', 'note' => 'Absent'])->assertOk();
        $this->postJson($url, ['event' => 'picked_up'])->assertOk();
        $this->postJson($url, ['event' => 'delivered', 'amount' => 61000])->assertUnprocessable();
        $file = UploadedFile::fake()->createWithContent('proof.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aLKoAAAAASUVORK5CYII='));
        $this->postJson($url, ['event' => 'delivered', 'amount' => 61000, 'proof' => $file])->assertOk();
        $this->assertDatabaseHas('orders', ['id' => 2, 'status' => 'completed']);
        $this->login('admin');
        $settle = ['branch_id' => 2, 'shipper_branch_user_id' => $staff->id, 'received_amount' => 61000, 'cod_collection_ids' => [1]];
        $this->postJson('/api/v1/admin/cod-settlements', $settle)->assertCreated();
        $this->postJson('/api/v1/admin/cod-settlements', $settle)->assertUnprocessable();
    }

    public function test_lot_priority_safety_and_expiring_payment(): void
    {
        DB::table('product_variants')->where('id', 3)->update(['track_lot' => true, 'track_expiry' => true]);
        DB::table('inventory_balances')->where('variant_id', 3)->where('stock_location_id', 1)->update(['on_hand_qty' => 0]);
        DB::table('branch_products')->where('variant_id', 3)->where('branch_id', 1)->update(['safety_stock' => 1]);
        $stock = app(ProcurementAndInventoryService::class);
        foreach ([10, 3, -2] as $days) {
            $lot = $stock->upsertLot(['variant_id' => 3, 'lot_code' => 'QA'.$days, 'expires_at' => now()->addDays($days)->toDateString()]);
            if ($days === 3) {
                $first = $lot->id;
            }
            $stock->createInventoryDocument(['type' => 'receipt', 'branch_id' => 1, 'status' => 'posted', 'items' => [['stock_location_id' => 1, 'variant_id' => 3, 'lot_id' => $lot->id, 'quantity' => 2, 'unit_cost' => 1000]]], 1);
        }
        $this->assertEquals(3, $this->getJson('/api/v1/branches/1/skus/3')->assertOk()->json('data.available_qty'));
        $this->login('khach');
        $id = $this->postJson('/api/v1/carts', ['branch_id' => 1])->json('data.id');
        $this->putJson("/api/v1/carts/$id/items/3", ['quantity' => 2])->assertOk();
        $order = $this->postJson('/api/v1/orders', ['cart_id' => $id, 'fulfillment_type' => 'pickup', 'payment_method' => 'bank_transfer'])->assertCreated()->json('data.id');
        $this->assertDatabaseHas('stock_reservations', ['lot_id' => $first, 'quantity' => 2, 'status' => 'active']);
        $this->login('admin');
        $this->postJson("/api/v1/admin/orders/$order/status", ['status' => 'confirmed'])->assertUnprocessable();
        $this->travel(20)->minutes();
        $this->artisan('store:process')->assertSuccessful();
        $this->assertDatabaseHas('orders', ['id' => $order, 'status' => 'cancelled']);
        $this->assertDatabaseHas('payments', ['order_id' => $order, 'status' => 'expired']);
        $this->assertDatabaseHas('inventory_lot_balances', ['lot_id' => $first, 'reserved_qty' => 0]);
        $count = DB::table('notifications')->count();
        $this->assertGreaterThan(0, $count);
        $this->artisan('store:process')->assertSuccessful();
        $this->assertDatabaseCount('notifications', $count);
    }

    public function test_coupon_scope_and_release(): void
    {
        $this->login('khach');
        $id = $this->postJson('/api/v1/carts', ['branch_id' => 1])->json('data.id');
        $body = ['cart_id' => $id, 'fulfillment_type' => 'pickup', 'payment_method' => 'cod', 'coupon_code' => 'FRESH10'];
        $url = "/api/v1/carts/$id/quote";
        app(PromotionAndCrmService::class)->updatePromotion(1, ['variant_ids' => [1]]);
        DB::table('coupons')->where('code', 'FRESH10')->update(['usage_limit' => 1]);
        $this->putJson("/api/v1/carts/$id/items/2", ['quantity' => 1])->assertOk();
        $this->postJson($url, $body)->assertUnprocessable();
        $this->putJson("/api/v1/carts/$id/items/1", ['quantity' => 1])->assertOk();
        PromotionTimeWindow::create(['promotion_id' => 1, 'weekday' => now('Asia/Ho_Chi_Minh')->addDay()->isoWeekday(), 'starts_at_local' => '00:00:00', 'ends_at_local' => '23:59:59', 'ends_next_day' => false]);
        $this->postJson($url, $body)->assertUnprocessable();
        DB::table('promotion_time_windows')->where('promotion_id', 1)->delete();
        $this->postJson($url, $body)->assertOk()->assertJsonPath('data.discount_total_vnd', 3500);
        $order = $this->postJson('/api/v1/orders', $body)->assertCreated()->json('data.id');
        $this->postJson("/api/v1/orders/$order/cancel", ['reason' => 'QA'])->assertOk();
        $this->assertDatabaseHas('coupon_redemptions', ['order_id' => $order, 'status' => 'released']);
    }

    public function test_reference_checkout_at_noon_and_partial_return(): void
    {
        Storage::fake('local');
        $this->travelTo(now('Asia/Ho_Chi_Minh')->addDay()->setTime(12, 59)->timezone(config('app.timezone')));
        $this->artisan('store:tiers')->assertSuccessful();
        DB::table('customer_memberships')->where('customer_id', 1)->update(['membership_tier_id' => 2]);
        DB::table('product_variants')->where('id', 1)->update(['default_price' => 40000]);
        DB::table('product_variants')->where('id', 2)->update(['default_price' => 10000]);
        BranchSetting::create(['branch_id' => 1, 'key' => 'delivery.flat_fee_vnd', 'value_json' => 15000, 'updated_by' => 1]);
        $crm = app(PromotionAndCrmService::class);
        $crm->updatePromotion(1, ['is_stackable' => true, 'membership_tier_ids' => [2]]);
        $common = ['starts_at' => now()->subDay(), 'ends_at' => now()->addDay(), 'is_stackable' => true];
        $crm->createPromotion($common + ['type' => 'item_discount', 'name' => 'Lunch', 'variant_ids' => [1], 'discount_type' => 'percent', 'discount_value' => 25,
            'time_windows' => [['weekday' => now('Asia/Ho_Chi_Minh')->isoWeekday(), 'starts_at_local' => '11:00:00', 'ends_at_local' => '13:00:00']]]);
        $crm->createPromotion($common + ['type' => 'shipping_discount', 'name' => 'Delivery', 'discount_type' => 'fixed', 'discount_value' => 5000]);
        $this->login('khach');
        $cart = $this->postJson('/api/v1/carts', ['branch_id' => 1])->json('data.id');
        foreach ([1, 2] as $sku) {
            $this->putJson("/api/v1/carts/$cart/items/$sku", ['quantity' => 2])->assertOk();
        }
        $body = ['cart_id' => $cart, 'fulfillment_type' => 'delivery', 'payment_method' => 'cod', 'address_id' => 1, 'coupon_code' => 'FRESH10', 'points' => 16, 'version' => 3];
        $quote = "/api/v1/carts/$cart/quote";
        $this->postJson($quote, $body)->assertOk()->assertJsonPath('data.grand_total_vnd', 74000);
        $this->travel(1)->minutes();
        $this->postJson($quote, $body)->assertOk()->assertJsonPath('data.grand_total_vnd', 92000);
        $this->postJson('/api/v1/orders', $body + ['expected_total_vnd' => 74000])->assertUnprocessable();
        $this->travel(-1)->minutes();
        $body['otp'] = $this->postJson('/api/v1/me/points/challenge', $body)->assertOk()->json('data.local_code');
        $id = $this->postJson('/api/v1/orders', $body)->assertCreated()->assertJsonPath('data.total_vnd', 74000)->json('data.id');
        $rice = DB::table('order_items')->where('order_id', $id)->where('variant_id', 1)->first();
        $this->assertEquals(48000, $rice->line_total);
        $this->assertEquals(12, $rice->points_used);
        $delivery = DB::table('deliveries')->where('order_id', $id)->value('id');
        $user = User::create(['name' => 'Courier', 'email' => 'shipper@freshmart.test', 'status' => 'active']);
        $staff = BranchUser::create(['branch_id' => 1, 'user_id' => $user->id, 'status' => 'active', 'joined_at' => now()]);
        $staff->roles()->attach(Role::create(['code' => 'shipper', 'name' => 'Courier', 'scope_type' => 'branch']));
        $this->login('admin');
        $this->postJson("/api/v1/admin/orders/$id/status", ['status' => 'confirmed'])->assertOk();
        $this->postJson("/api/v1/admin/deliveries/$delivery/assign", ['branch_user_id' => $staff->id])->assertOk();
        $this->login('shipper');
        $url = "/api/v1/me/deliveries/$delivery/event";
        $this->postJson($url, ['event' => 'picked_up'])->assertOk();
        $file = UploadedFile::fake()->createWithContent('proof.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aLKoAAAAASUVORK5CYII='));
        $this->postJson($url, ['event' => 'delivered', 'amount' => 74000, 'proof' => $file])->assertOk();
        $this->assertDatabaseHas('loyalty_accounts', ['points_balance' => 86]);
        $this->login('khach');
        $return = $this->postJson('/api/v1/returns', ['order_id' => $id, 'reason' => 'Damaged', 'items' => [['order_item_id' => $rice->id, 'quantity' => 1]]])->assertCreated()->json('data.id');
        $this->login('admin');
        $this->postJson("/api/v1/admin/returns/$return/approve")->assertOk();
        $payment = DB::table('payments')->where('order_id', $id)->value('id');
        $this->postJson('/api/v1/admin/refunds', ['payment_id' => $payment, 'return_id' => $return, 'amount' => 24000, 'reason' => 'Damaged'])->assertCreated();
        $this->assertDatabaseHas('loyalty_entries', ['order_id' => $id, 'type' => 'restore', 'points_delta' => 6]);
        $this->assertDatabaseHas('loyalty_entries', ['order_id' => $id, 'type' => 'reverse', 'points_delta' => -1]);
        $this->assertDatabaseHas('loyalty_accounts', ['points_balance' => 91]);
    }

    public function test_branch_policy_and_holiday_override(): void
    {
        $this->login('admin');
        $this->putJson('/api/v1/admin/branches/1/settings', ['key' => 'checkout.policy', 'value' => ['paused' => false, 'areas' => ['Other']]])->assertOk();
        $this->login('khach');
        $id = $this->postJson('/api/v1/carts', ['branch_id' => 1])->json('data.id');
        $this->putJson("/api/v1/carts/$id/items/1", ['quantity' => 1])->assertOk();
        $url = "/api/v1/carts/$id/quote";
        $this->postJson($url, ['fulfillment_type' => 'delivery', 'address_id' => 1])->assertUnprocessable();
        $this->postJson($url, ['fulfillment_type' => 'pickup'])->assertOk();
        $branch = Branch::findOrFail(1);
        $today = now($branch->timezone);
        $branch->businessHours()->create(['weekday' => $today->isoWeekday(), 'opens_at' => '00:00:00', 'closes_at' => '00:00:00', 'closes_next_day' => true]);
        $branch->dateOverrides()->create(['date' => $today->toDateString(), 'is_closed' => true]);
        $this->postJson($url, ['fulfillment_type' => 'pickup'])->assertUnprocessable();
    }

    public function test_late_transfer_before_scheduler_requires_one_refund(): void
    {
        $this->login('khach');
        $cart = $this->postJson('/api/v1/carts', ['branch_id' => 1])->json('data.id');
        $this->putJson("/api/v1/carts/$cart/items/1", ['quantity' => 1])->assertOk();
        $id = $this->postJson('/api/v1/orders', ['cart_id' => $cart, 'fulfillment_type' => 'pickup', 'payment_method' => 'bank_transfer'])->assertCreated()->json('data.id');
        $payment = DB::table('payments')->where('order_id', $id)->value('id');
        $this->travel(20)->minutes();
        $this->login('admin');
        $event = ['amount' => 35000, 'reference' => 'late-transfer', 'result' => 'success'];
        $this->postJson("/api/v1/admin/payments/$payment/record", $event)->assertOk()->assertJsonPath('data.result', 'refund_required');
        $this->assertDatabaseHas('orders', ['id' => $id, 'status' => 'cancelled']);
        $refund = ['reason' => 'Late', 'payment_id' => $payment, 'amount' => 35000];
        $this->postJson('/api/v1/admin/refunds', $refund)->assertCreated();
        $this->postJson('/api/v1/admin/refunds', $refund)->assertUnprocessable();
    }
}
