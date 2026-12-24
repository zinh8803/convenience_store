<?php

namespace Tests\Feature;

use App\Models\Payment;
use App\Models\User;
use App\Services\PartnerPayments;
use Database\Seeders\BranchStaffSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\StoreSampleTestCase;

class PhaseFiveTest extends StoreSampleTestCase
{
    private const API = '/api/v1/partners';

    public function test_branch_permissions_and_batch_replays(): void
    {
        $this->seed(BranchStaffSeeder::class);
        $body = ['branch_id' => 1, 'provider' => 'momo', 'enabled' => true];
        $line = ['kind' => 'payment', 'reference' => 'unknown', 'amount' => 100, 'fee' => 10];
        $batch = $body + ['code' => 'A', 'lines' => [$line]];
        $this->login('quanly.fm01');
        $this->postJson(self::API.'/channels', $body)->assertOk();
        $this->getJson(self::API.'?branch_id=1')->assertOk()->assertJsonPath('data.enabled', ['momo']);
        $this->getJson(self::API.'?branch_id=2')->assertForbidden();
        $this->postJson(self::API.'/channels', ['branch_id' => 2] + $body)->assertForbidden();
        $this->login('xem.fm01');
        $this->postJson(self::API.'/batches', $batch)->assertForbidden();
        $this->login('doisoat.fm01');
        $this->postJson(self::API.'/channels', $body)->assertForbidden();
        $this->postJson(self::API.'/batches', $batch)->assertOk();
        $this->postJson(self::API.'/batches', $batch)->assertOk();
        $this->postJson(self::API.'/batches', ['code' => 'B'] + $batch)->assertConflict();
        $this->postJson(self::API.'/batches', ['lines' => [['amount' => 20] + $line]] + $batch)->assertConflict();
        $this->assertDatabaseCount('partner_batches', 1);
        $row = $this->getJson(self::API.'?branch_id=1')->assertOk()->assertJsonPath('data.issues.0.issue', 'missing')->json('data.issues.0.id');
        $this->login('quanly.fm02');
        $this->getJson(self::API.'?branch_id=2')->assertOk()->assertJsonCount(0, 'data.issues')->assertJsonCount(0, 'data.enabled');
        $this->postJson(self::API.'/issues/'.$row, ['branch_id' => 2, 'resolution' => 'wrong'])->assertConflict();
        $this->login('doisoat.fm01');
        $this->postJson(self::API.'/issues/'.$row, ['branch_id' => 1, 'resolution' => 'checked'])->assertOk();
        $this->assertDatabaseHas('partner_batches', ['net' => 90]);
    }

    public function test_partner_checkout_late_partial_refund_and_settlement(): void
    {
        foreach (PartnerPayments::CHANNELS as $provider) {
            $this->login('khach');
            $cart = $this->postJson('/api/v1/carts', ['branch_id' => 1])->assertCreated()->json('data.id');
            $this->putJson("/api/v1/carts/$cart/items/1", ['quantity' => 1, 'version' => 1])->assertOk();
            $body = ['cart_id' => $cart, 'version' => 2, 'fulfillment_type' => 'pickup', 'payment_method' => 'gateway', 'payment_provider' => $provider];
            $this->withHeader('Idempotency-Key', (string) Str::uuid());
            $this->postJson('/api/v1/orders', $body)->assertUnprocessable();
            $this->login('admin');
            $toggle = ['branch_id' => 1, 'provider' => $provider];
            $this->postJson(self::API.'/channels', $toggle + ['enabled' => true])->assertOk();
            $this->login('khach');
            $this->withHeader('Idempotency-Key', (string) Str::uuid());
            $order = $this->postJson('/api/v1/orders', $body)->assertCreated()->json('data.id');
            $this->login('admin');
            $this->postJson(self::API.'/channels', $toggle + ['enabled' => false])->assertOk();
            $p = Payment::where('order_id', $order)->firstOrFail();
            $this->assertSame($provider, $p->provider);
            $url = "/api/v1/admin/payments/$p->id/record";
            $event = ['amount' => $p->amount, 'reference' => 'paid', 'result' => 'success'];
            $this->postJson($url, ['result' => 'failed', 'reference' => 'fail'] + $event)->assertOk()->assertJsonPath('data.result', 'failed');
            $this->postJson($url, ['amount' => $p->amount + 1, 'reference' => 'over'] + $event)->assertOk()->assertJsonPath('data.result', 'mismatch');
            DB::table('stock_reservations')->whereIn('order_item_id', DB::table('order_items')->where('order_id', $order)->select('id'))->update(['expires_at' => now()->subMinute()]);
            $this->postJson($url, $event)->assertOk()->assertJsonPath('data.result', 'refund_required');
            $this->postJson($url, $event)->assertOk();
            $refund = ['payment_id' => $p->id, 'amount' => 1000, 'reason' => 'partial'];
            $this->withHeader('Idempotency-Key', (string) Str::uuid());
            $ref = $this->postJson('/api/v1/admin/refunds', $refund)->assertCreated()->assertJsonPath('data.status', 'pending')->json('data.provider_refund_id');
            $this->withHeader('Idempotency-Key', (string) Str::uuid());
            $this->postJson('/api/v1/admin/refunds', ['amount' => $p->amount] + $refund)->assertUnprocessable();
            $this->getJson(self::API.'?branch_id=1')->assertOk()
                ->assertJsonPath('data.outstanding.total', 1)
                ->assertJsonPath('data.outstanding.items.0.kind', 'payment');
            $this->artisan('store:partner-refunds')->assertSuccessful();
            $this->artisan('store:partner-refunds')->assertSuccessful();
            $this->assertDatabaseHas('refunds', ['provider_refund_id' => $ref, 'status' => 'succeeded']);
            $this->getJson(self::API.'?branch_id=1&page=999')->assertOk()
                ->assertJsonPath('data.outstanding.total', 2)
                ->assertJsonPath('data.outstanding.page', 1);
            $this->getJson(self::API.'?branch_id=2')->assertOk()->assertJsonCount(0, 'data.outstanding.items');
            $lines = [['kind' => 'payment', 'amount' => $p->amount, 'fee' => 50, 'reference' => 'paid'], ['kind' => 'refund', 'amount' => 1000, 'fee' => 0, 'reference' => $ref]];
            $this->postJson(self::API.'/batches', $toggle + ['code' => 'batch1', 'lines' => $lines])->assertOk();
            $this->getJson(self::API.'?branch_id=1')->assertOk()->assertJsonPath('data.outstanding.total', 0);
            $this->assertDatabaseHas('partner_batches', ['provider' => $provider, 'net' => $p->amount - 1050]);
            $this->assertDatabaseHas('partner_entries', ['provider' => $provider, 'reference' => $ref, 'issue' => null, 'expected' => 1000]);
        }
    }

    public function test_health_cache_and_proofs_stay_in_branch(): void
    {
        $this->login('admin');
        $disk = Storage::fake('local');
        $delivery = DB::table('deliveries')->first();
        $order = DB::table('orders')->find($delivery->order_id);
        DB::table('orders')->where('id', $order->id)->update(['status' => 'preparing', 'updated_at' => now()->subMinutes(20)]);
        DB::table('delivery_events')->insert([
            'delivery_id' => $delivery->id, 'event_type' => 'review', 'proof_path' => 'private/test.jpg',
            'operation_key' => (string) Str::uuid(), 'occurred_at' => now(), 'created_at' => now(),
        ]);
        $url = self::API.'?branch_id=';
        $view = $this->getJson($url.$order->branch_id)->assertOk()->assertJsonPath('data.health.missing', 1);
        $this->assertContains($order->order_number, $view->json('data.health.late'));
        $other = $this->getJson($url.($order->branch_id === 1 ? 2 : 1))->assertOk()->assertJsonPath('data.health.missing', 0);
        $this->assertNotContains($order->order_number, $other->json('data.health.late'));
        $disk->put('private/test.jpg', 'proof');
        $this->travel(16)->seconds();
        $this->getJson($url.$order->branch_id)->assertOk()->assertJsonPath('data.health.missing', 0);
    }

    public function test_revoked_session_rejects_refresh(): void
    {
        $user = User::where('email', 'khach@freshmart.test')->firstOrFail();
        $password = Str::random(20);
        $user->update(['password_hash' => $password]);
        $session = $this->postJson('/api/v1/auth/mobile/login', ['email' => $user->email, 'password' => $password])->assertOk()->json('data');
        $this->withToken($session['access_token'])->postJson('/api/v1/auth/logout')->assertNoContent();
        $this->postJson('/api/v1/auth/mobile/refresh', ['refresh_token' => $session['refresh_token']])
            ->assertUnauthorized()->assertJsonPath('error.code', 'SESSION_REVOKED');
        $this->getJson('/api/v1/me')->assertUnauthorized();
    }

    public function test_coupon_cutoff_requires_a_fresh_quote(): void
    {
        $this->travelTo(now('Asia/Ho_Chi_Minh')->setTime(12, 59)->timezone(config('app.timezone')));
        $this->login('khach');
        $cart = $this->postJson('/api/v1/carts', ['branch_id' => 1])->assertCreated()->json('data.id');
        $this->putJson("/api/v1/carts/$cart/items/1", ['quantity' => 1])->assertOk();
        DB::table('coupons')->where('code', 'FRESH10')->update(['ends_at' => now()->addMinute()]);
        $url = "/api/v1/carts/$cart/quote";
        $options = ['version' => 2, 'fulfillment_type' => 'pickup'];
        $discounted = $options + ['coupon_code' => 'FRESH10'];
        $quote = $this->postJson($url, $discounted)->assertOk()->json('data');
        $this->assertGreaterThan(0, $quote['discount_total_vnd']);
        $this->travel(1)->minutes();
        $this->postJson('/api/v1/orders', $discounted + ['cart_id' => $cart, 'payment_method' => 'cod', 'expected_total_vnd' => $quote['grand_total_vnd']])->assertUnprocessable();
        $this->assertDatabaseHas('carts', ['id' => $cart, 'status' => 'active']);
        $this->postJson($url, $options)->assertOk()->assertJsonPath('data.discount_total_vnd', 0);
    }

    public function test_failed_notification_does_not_block_later_events(): void
    {
        $events = DB::table('outbox_events');
        $data = ['event_type' => 'order.placed', 'aggregate_type' => 'order', 'payload_json' => '{}',
            'status' => 'pending', 'attempts' => 0, 'available_at' => now(), 'created_at' => now(), 'updated_at' => now()];
        $bad = $events->insertGetId(['aggregate_id' => '999999'] + $data);
        $good = $events->insertGetId(['aggregate_id' => '2'] + $data);
        $this->artisan('store:process')->assertSuccessful();
        $this->artisan('store:process')->assertSuccessful();
        $this->assertDatabaseHas('outbox_events', ['id' => $good, 'status' => 'processed']);
        $this->assertDatabaseHas('outbox_events', ['id' => $bad, 'attempts' => 1, 'status' => 'pending']);
        foreach ([1, 2, 4, 8] as $minutes) {
            $this->travel($minutes)->minutes();
            $this->artisan('store:process')->assertSuccessful();
        }
        $this->assertDatabaseHas('outbox_events', ['id' => $bad, 'attempts' => 5, 'status' => 'failed']);
    }

    private function latePayment(): Payment
    {
        $this->login('admin');
        $payment = Payment::where('order_id', 2)->firstOrFail();
        $payment->order->update(['status' => 'cancelled']);
        $payment->update(['method' => 'gateway', 'provider' => 'momo', 'status' => 'pending', 'amount' => 50000]);
        $this->postJson("/api/v1/admin/payments/$payment->id/record", [
            'reference' => 'late-pr9', 'amount' => 50000, 'result' => 'success',
        ])->assertOk()->assertJsonPath('data.result', 'refund_required');

        return $payment;
    }

    public function test_retry_of_partial_partner_refund_cannot_issue_a_second_refund(): void
    {
        $payment = $this->latePayment();
        $body = ['payment_id' => $payment->id, 'amount' => 1000, 'reason' => 'partial'];
        $url = '/api/v1/admin/refunds';
        $this->postJson($url, $body)->assertUnprocessable();
        $this->withHeader('Idempotency-Key', (string) Str::uuid());
        $id = $this->postJson($url, $body)->assertCreated()->json('data.id');
        $this->postJson($url, $body)->assertCreated()->assertJsonPath('data.id', $id);
        $this->postJson($url, ['amount' => 1200] + $body)->assertConflict();
        $this->artisan('store:partner-refunds')->assertSuccessful();
        $this->postJson($url, $body)->assertCreated()->assertJsonPath('data.id', $id)->assertJsonPath('data.status', 'succeeded');
        $this->assertSame(1, $payment->refunds()->count());
    }

    public function test_late_payment_issue_stays_open_until_fully_refunded(): void
    {
        $payment = $this->latePayment();
        $entry = DB::table('partner_entries')->where('reference', 'late-pr9')->first();
        $url = self::API.'/issues/'.$entry->id;
        $note = ['branch_id' => $entry->branch_id, 'resolution' => 'Đã hoàn tiền'];
        $this->postJson($url, $note)->assertConflict();
        $check = function ($due, $processing, $refunded) use ($payment) {
            $this->getJson('/api/v1/admin/payments')->assertOk()->assertJsonFragment([
                'id' => $payment->id, 'refund_due' => $due, 'processing' => $processing, 'refunded' => $refunded,
            ]);
        };
        $check(50000, 0, 0);
        $balance = 50000;
        foreach ([1000, 49000] as $amount) {
            $this->withHeader('Idempotency-Key', (string) Str::uuid())
                ->postJson('/api/v1/admin/refunds', ['payment_id' => $payment->id, 'amount' => $amount, 'reason' => 'late'])->assertCreated();
            $this->postJson($url, $note)->assertConflict();
            $check($balance - $amount, $amount, 50000 - $balance);
            $balance -= $amount;
            $this->artisan('store:partner-refunds')->assertSuccessful();
            $check($balance, 0, 50000 - $balance);
        }
        $this->postJson($url, $note)->assertOk();
    }
}
