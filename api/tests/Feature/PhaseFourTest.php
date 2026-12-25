<?php

namespace Tests\Feature;

use App\Models\CashMovement;
use App\Models\Notification;
use App\Models\Order;
use App\Models\OrderReturn;
use App\Models\ProductBarcode;
use App\Models\ProductVariant;
use App\Repositories\Contracts\InventoryRepositoryInterface;
use Database\Seeders\BranchStaffSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\StoreSampleTestCase;

class PhaseFourTest extends StoreSampleTestCase
{
    private array $ctx = [];

    private function act($op, $data = [], $status = 200)
    {
        $res = $this->postJson('/api/v1/counter/'.$op, $data + $this->ctx + ['key' => (string) Str::uuid()]);
        $this->assertSame($status, $res->status(), substr($res->getContent(), 0, 410));
        if ($s = $res->json('data.shift')) {
            $this->ctx['shift_id'] = $s['id'];
            $this->ctx['version'] = $s['version'];
        }

        return $res->json('data');
    }

    private function setupTill($i = 1)
    {
        $this->ctx = ['branch_id' => $i];
        $this->login("quanly.fm0$i");
        $this->ctx['terminal_id'] = $this->act('register', ['code' => 'T01', 'name' => 'Quầy 1'])['id'];
        $this->login("thungan.fm0$i");
        $this->act('open', ['amount' => 500000]);
    }

    private function scan()
    {
        return $this->act('scan', ['barcode' => ProductVariant::find(1)->sku])['shift']['basket'];
    }

    public function test_branch_sale_replay_and_print(): void
    {
        $this->seed(BranchStaffSeeder::class);
        foreach ([1, 2, 3] as $i) {
            $this->setupTill($i);
            $this->act('open', ['amount' => 0], 422);
            $this->act('scan', ['barcode' => 'INVALID'], 422);
            $payload = ['barcode' => ProductVariant::find(1)->sku, 'key' => (string) Str::uuid()] + $this->ctx;
            $sale = $this->act('scan', $payload)['shift']['basket'];
            $this->assertTrue($this->act('scan', $payload)['replayed']);
            $this->act('scan', ['version' => 1, 'barcode' => $payload['barcode']], 409);
            $this->assertEquals(2, $this->scan()['lines'][0]['qty']);
            $this->act('quantity', ['id' => 1, 'qty' => 1]);
            $this->act('pay', ['amount' => 1, 'method' => 'cash'], 422);
            $pay = ['amount' => 100000, 'method' => 'cash', 'key' => (string) Str::uuid()] + $this->ctx;
            $receipt = $this->act('pay', $pay)['receipt'];
            $replay = $this->act('pay', $pay);
            $this->assertTrue($replay['replayed']);
            $this->assertSame($receipt['number'], $replay['receipt']['number']);
            $this->assertEquals(100000 - $sale['total'], $receipt['change']);
            $this->act('print', ['number' => $receipt['number'], 'status' => 'failed']);
            $this->act('print', ['number' => $receipt['number'], 'status' => 'printed']);
            $this->assertEquals($i, Order::where('channel', 'pos')->count());
            $this->assertEquals($i * 2, DB::table('receipt_print_logs')->count());
            $this->getJson('/api/v1/counter?'.http_build_query($this->ctx))->assertOk()->assertJsonPath('data.shift.expected', 500000 + $sale['total']);
            $this->act('close', ['amount' => 500000 + $sale['total']]);
        }
    }

    public function test_member_display_and_variance(): void
    {
        $this->seed(BranchStaffSeeder::class);
        $this->setupTill();
        $code = $this->act('pairing')['code'];
        $token = $this->postJson('/api/v1/counter/pair', compact('code'))->assertOk()->json('data.token');
        $this->postJson('/api/v1/counter/pair', compact('code'))->assertForbidden();
        $this->scan();
        $this->act('member', ['member' => '0900000011']);
        $this->act('discount', ['points' => 1]);
        $this->act('otp');
        $this->withToken($token)->getJson('/api/v1/counter/display')->assertOk()->assertDontSee('0900000011')->assertJsonPath('data.version', $this->ctx['version']);
        $this->postJson('/api/v1/counter/reset', $this->ctx)->assertUnauthorized();
        $this->login('thungan.fm01');
        preg_match('/Mã (\d{6})/', Notification::where('type', 'pos_verification')->firstOrFail()->title, $matches);
        $this->act('pay', ['amount' => 100000, 'method' => 'cash'], 422);
        $receipt = $this->act('pay', ['amount' => 100000, 'method' => 'cash', 'otp' => $matches[1]])['receipt'];
        $this->act('return', ['number' => $receipt['number'], 'reason' => 'Hoàn', 'items' => [['order_item_id' => $receipt['lines'][0]['item'], 'quantity' => 1]]]);
        $this->login('quanly.fm01');
        $this->act('refund', ['id' => OrderReturn::query()->max('id')]);
        $this->login('thungan.fm01');
        $this->act('movement', ['type' => 'cash_in', 'amount' => 1450000, 'reason' => 'Kiểm quỹ']);
        $this->act('close', ['amount' => 1940000], 422);
        $s = $this->act('close', ['amount' => 1940000, 'reason' => 'Thiếu tiền'])['shift'];
        $this->assertEquals(-10000, $s['variance']);
        $this->withToken($token)->getJson('/api/v1/counter/display')->assertForbidden();
        $this->login('quanly.fm01');
        $this->act('approve', ['reason' => 'Đã kiểm']);
    }

    public function test_pos_permissions_and_simulator(): void
    {
        $this->seed(BranchStaffSeeder::class);
        $this->setupTill();
        foreach (['khach', 'xem.fm01', 'kho.fm01', 'hoan.fm01', 'thungan.fm02', 'quanly.fm03'] as $role) {
            $this->login($role);
            $this->getJson('/api/v1/counter?branch_id=1')->assertForbidden();
            $this->act('reset', [], 403);
        }
        $this->login('thungan.fm01');
        foreach (['qr', 'card'] as $method) {
            $b = $this->scan();
            $i = $this->act('intent', compact('method'))['shift']['basket']['intent'];
            $data = ['amount' => $b['total'], 'method' => $method];
            $this->act('pay', $data, 409);
            $this->act('confirm', $i, 403);
            $this->login('quanly.fm01');
            $this->act('confirm', ['amount' => 1] + $i, 409);
            $this->act('confirm', $i);
            $this->login('thungan.fm01');
            $this->act('pay', $data);
        }
        $this->assertEquals(500000, $this->act('close', ['amount' => 500000])['shift']['expected']);
    }

    public function test_cash_reconciliation_with_real_cod_link_and_independent_approval(): void
    {
        $this->seed(BranchStaffSeeder::class);
        $this->setupTill();
        $sid = $this->ctx['shift_id'];
        $staff = DB::table('branch_users')->where('branch_id', 1)->first();
        $actor = $staff->user_id;
        foreach (['sale' => 1200000, 'refund' => -50000] as $type => $value) {
            CashMovement::create(['cashier_shift_id' => $sid, 'amount_signed' => $value, 'type' => $type, 'operation_key' => Str::uuid()->toString(), 'occurred_at' => now(), 'created_by' => $actor]);
        }
        $cod = DB::table('cod_settlements')->insertGetId(['branch_id' => 1, 'shipper_branch_user_id' => $staff->id, 'status' => 'settled', 'expected_amount' => 300000, 'received_amount' => 300000, 'difference_amount' => 0, 'received_by' => $actor, 'settled_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
        $this->act('cod', ['id' => $cod]);
        $this->act('cod', ['id' => $cod], 409);
        $s = $this->act('close', ['amount' => 1940000, 'reason' => 'Đã đếm lại'])['shift'];
        $this->assertSame(1950000, $s['expected']);
        $this->assertSame(-10000, $s['variance']);
        $this->act('approve', ['reason' => 'Sai vai trò'], 403);
        $this->act('open', ['amount' => 0], 422);
        $this->login('quanly.fm01');
        $this->act('approve', ['reason' => 'Xác nhận']);
    }

    public function test_web_reservation_beats_pos_and_pos_beats_app_for_last_piece(): void
    {
        $this->seed(BranchStaffSeeder::class);
        $this->setupTill();
        $v = ProductVariant::findOrFail(1);
        DB::table('branch_products')->where('branch_id', 1)->where('variant_id', 1)->update(['safety_stock' => 0]);
        $balance = app(InventoryRepositoryInterface::class)->findSellableBalancesForBranch(1, 1)->first();
        $balance->update(['on_hand_qty' => 1, 'reserved_qty' => 0]);
        $this->scan();
        $this->login('khach');
        $id = $this->postJson('/api/v1/carts', ['branch_id' => 1])->assertCreated()->json('data.id');
        $this->putJson("/api/v1/carts/$id/items/1", ['quantity' => 1])->assertOk();
        $payload = ['cart_id' => $id, 'payment_method' => 'cod', 'fulfillment_type' => 'pickup'];
        $order = $this->postJson('/api/v1/orders', $payload)->assertCreated()->json('data.id');
        $this->login('thungan.fm01');
        $this->act('pay', ['amount' => 100000, 'method' => 'cash'], 409);
        $this->assertDatabaseCount('pos_receipts', 0);
        $this->login('khach');
        $this->postJson("/api/v1/orders/$order/cancel")->assertOk();
        $id = $this->postJson('/api/v1/carts', ['branch_id' => 1])->assertCreated()->json('data.id');
        $this->putJson("/api/v1/carts/$id/items/1", ['quantity' => 1])->assertOk();
        $this->login('thungan.fm01');
        $this->act('pay', ['amount' => 100000, 'method' => 'cash']);
        $this->login('khach');
        $this->postJson('/api/v1/orders', ['cart_id' => $id] + $payload)->assertStatus(422);
        $this->assertEquals(0, $balance->refresh()->on_hand_qty);
    }

    public function test_pair_expiry_and_replacing_device_and_barcode(): void
    {
        $this->seed(BranchStaffSeeder::class);
        $this->setupTill();
        $code = $this->act('pairing')['code'];
        $this->travel(3)->minutes();
        $this->postJson('/api/v1/counter/pair', compact('code'))->assertForbidden();
        $this->travelBack();
        ProductBarcode::create(['variant_id' => 1, 'barcode' => '00001234', 'is_primary' => true]);
        $this->act('scan', ['barcode' => '00001234']);
        $this->act('scan', ['barcode' => '1234'], 422);
        $this->act('close', ['amount' => 0], 409);
        $this->act('reset');
        $this->act('close', ['amount' => 500000]);
    }

    public function test_admin_shift_requires_cashier_from_terminal_branch(): void
    {
        $this->seed(BranchStaffSeeder::class);
        $this->setupTill();
        $this->act('close', ['amount' => 500000]);
        $this->login('admin');
        $other = DB::table('branch_users')->where('branch_id', 2)->value('id');
        $this->postJson('/api/v1/admin/pos/shifts/open', ['pos_terminal_id' => $this->ctx['terminal_id'], 'cashier_branch_user_id' => $other, 'opening_cash' => 0])->assertStatus(422);
        $this->assertDatabaseMissing('cashier_shifts', ['status' => 'open']);
    }

    public function test_cash_refund_requires_counter_movement(): void
    {
        $this->seed(BranchStaffSeeder::class);
        $this->setupTill();
        $this->scan();
        $receipt = $this->act('pay', ['amount' => 100000, 'method' => 'cash'])['receipt'];
        $this->act('return', ['number' => $receipt['number'], 'reason' => 'Lỗi', 'items' => [['order_item_id' => $receipt['lines'][0]['item'], 'quantity' => 1]]]);
        $return = OrderReturn::latest('id')->firstOrFail();
        $this->login('admin');
        $this->postJson('/api/v1/admin/returns/'.$return->id.'/approve')->assertSuccessful();
        $this->postJson('/api/v1/admin/refunds', ['payment_id' => $return->order->payments->first()->id, 'return_id' => $return->id, 'reason' => 'Hoàn', 'amount' => $receipt['total']])->assertStatus(422);
        $this->assertFalse($return->refunds()->exists());
        $this->login('quanly.fm01');
        $this->assertSame(500000, $this->act('refund', ['id' => $return->id])['shift']['expected']);
    }

    public function test_removing_last_line_forgets_previous_member(): void
    {
        $this->seed(BranchStaffSeeder::class);
        $this->setupTill();
        $this->scan();
        $this->act('member', ['member' => '0900000011']);
        $this->act('quantity', ['id' => 1, 'qty' => 0]);
        $this->assertNull($this->scan()['member']);
    }

    public function test_switching_to_cash_preserves_redeemed_points(): void
    {
        $this->seed(BranchStaffSeeder::class);
        $this->setupTill();
        $this->scan();
        $this->act('member', ['member' => '0900000011']);
        $before = $this->act('discount', ['points' => 1])['shift']['basket'];
        $i = $this->act('intent', ['method' => 'card'])['shift']['basket']['intent'];
        $this->act('cancel-intent', ['reference' => 'old'], 409);
        $after = $this->act('cancel-intent', ['reference' => $i['reference']])['shift']['basket'];
        $this->assertArrayNotHasKey('intent', $after);
        $this->assertSame($before['total'], $after['total']);
        $this->assertSame(1, $after['points']);
    }

    public function test_confirmed_payment_must_be_settled_or_voided(): void
    {
        $this->seed(BranchStaffSeeder::class);
        $this->setupTill();
        $this->scan();
        $i = $this->act('intent', ['method' => 'qr'])['shift']['basket']['intent'];
        $this->login('quanly.fm01');
        $this->act('confirm', $i);
        $this->login('thungan.fm01');
        $this->act('reset', [], 409);
        $this->act('cancel-intent', ['reference' => $i['reference']], 409);
        $this->act('intent', ['method' => 'card'], 409);
        $this->act('void', ['reference' => $i['reference']], 403);
        $this->login('quanly.fm01');
        $this->act('void', ['reference' => $i['reference']]);
        $this->login('thungan.fm01');
        $this->act('reset');
    }
}
