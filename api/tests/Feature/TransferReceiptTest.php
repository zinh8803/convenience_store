<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\StockTransfer;
use Database\Seeders\BranchOperationsSeeder;
use Database\Seeders\BranchStaffSeeder;
use Database\Seeders\TransferReceiptSeeder;
use Illuminate\Support\Facades\DB;
use Tests\StoreSampleTestCase;

final class TransferReceiptTest extends StoreSampleTestCase
{
    private const ROOT = '/api/v1/admin/inventory/transfers';

    private function prepare(): void
    {
        $this->seed(BranchStaffSeeder::class);
        $this->seed(BranchOperationsSeeder::class);
        $this->seed(TransferReceiptSeeder::class);
        $this->seed(TransferReceiptSeeder::class);
        $this->assertDatabaseCount('stock_transfers', 15);
    }

    private function balance(int $location, int $variant): float
    {
        return (float) DB::table('inventory_balances')->where(['stock_location_id' => $location, 'variant_id' => $variant])->value('on_hand_qty');
    }

    public function test_partial_replay_and_shortage_on_all_three_routes(): void
    {
        $this->prepare();
        foreach ([1, 2, 3] as $from) {
            $to = $from % 3 + 1;
            $third = $to % 3 + 1;
            $ticket = StockTransfer::where('code', "QA-FM0$from-PART")->firstOrFail();
            $item = $ticket->items->first();
            $url = self::ROOT.'/'.$ticket->id;
            $qty = fn ($amount, $version = 1) => ['version' => $version, 'items' => [['item_id' => $item->id, 'received_qty' => $amount]]];
            $initial = $this->balance($to, $item->variant_id);
            foreach (["xem.fm0$to", "kho.fm0$to", "quanly.fm0$from", "quanly.fm0$third", "shipper.fm0$to", "baocao.fm0$to", "thungan.fm0$to", "hoan.fm0$to", "doisoat.fm0$to", "don.fm0$to", "duyet.fm0$to"] as $name) {
                $this->login($name);
                $this->postJson("$url/receive", $qty(1))->assertForbidden();
            }
            $this->login("quanly.fm0$to");
            foreach ([-1, 0, 0.5, 4] as $bad) {
                $this->postJson("$url/receive", $qty($bad))->assertUnprocessable();
            }
            $this->postJson("$url/receive", ['version' => 1, 'items' => [['item_id' => 99999, 'received_qty' => 1]]])->assertUnprocessable();
            $this->postJson("$url/receive", ['version' => 1, 'items' => array_merge($qty(1)['items'], $qty(1)['items'])])->assertUnprocessable();
            $this->postJson("$url/receive", $qty(1))->assertOk()->assertJsonPath('data.status', 'partial');
            $this->postJson("$url/receive", $qty(1))->assertConflict();
            $this->postJson("$url/receive")->assertConflict();
            $this->postJson("$url/receive", $qty(0, 2) + ['report_shortage' => true])->assertUnprocessable();
            $this->postJson("$url/receive", $qty(2, 2) + ['report_shortage' => true, 'note' => 'Enough'])->assertUnprocessable();
            $this->postJson("$url/receive", $qty(0, 2) + ['report_shortage' => true, 'note' => 'Missing'])->assertOk()->assertJsonPath('data.status', 'shortage');
            $this->assertEquals($initial + 1, $this->balance($to, $item->variant_id));
            $this->postJson("$url/receive", $qty(2, 3))->assertConflict();
            $resolution = ['version' => 3, 'decision' => 'resume', 'note' => 'Found'];
            $this->postJson("$url/resolve", $resolution)->assertForbidden();
            $this->login("quanly.fm0$from");
            $this->postJson("$url/resolve", $resolution)->assertOk();
            $this->postJson("$url/resolve", $resolution)->assertConflict();
            $this->login("quanly.fm0$to");
            $this->postJson("$url/receive", $qty(2, 4))->assertOk()->assertJsonPath('data.status', 'received');
            $this->assertEquals($initial + 3, $this->balance($to, $item->variant_id));
            $this->assertEquals(5, $item->refresh()->received_qty);
            $this->assertEquals(5, $ticket->events()->count());
            $this->assertEquals(4, $ticket->inventoryDocuments()->count());
        }
    }

    public function test_loss_return_and_separation_of_duties(): void
    {
        $this->prepare();
        foreach ([1 => 'return', 2 => 'loss'] as $from => $decision) {
            $ticket = StockTransfer::where('code', "QA-FM0$from-SHORT")->firstOrFail();
            $item = $ticket->items->first();
            $source = $this->balance($from, $item->variant_id);
            $dest = $this->balance($from + 1, $item->variant_id);
            $url = self::ROOT.'/'.$ticket->id.'/resolve';
            $data = ['version' => 1, 'decision' => $decision, 'note' => 'QA'];
            $this->login('chuyenkho');
            $this->postJson($url, $data)->assertForbidden();
            $this->login("quanly.fm0$from");
            $this->postJson($url, ['version' => 0] + $data)->assertUnprocessable();
            $this->postJson($url, ['note' => ' '] + $data)->assertUnprocessable();
            $this->postJson($url, $data)->assertOk()->assertJsonPath('data.status', $decision === 'return' ? 'returned' : 'lost');
            $this->postJson($url, $data)->assertConflict();
            $this->assertEquals($source + ($decision === 'return' ? 3 : 0), $this->balance($from, $item->variant_id));
            $this->assertEquals($dest, $this->balance($from + 1, $item->variant_id));
            $this->assertEquals(2, $item->refresh()->received_qty);
            $this->assertEquals($decision === 'return' ? 3 : 2, $ticket->inventoryDocuments()->count());
        }
        $ticket = StockTransfer::where('code', 'QA-FM01-SENT')->firstOrFail();
        $url = self::ROOT.'/'.$ticket->id;
        $this->login('admin');
        $this->postJson("$url/receive", ['version' => 0, 'items' => [['item_id' => $ticket->items->first()->id, 'received_qty' => 0]], 'report_shortage' => true, 'note' => 'Missing all'])->assertOk();
        $this->postJson("$url/resolve", $data)->assertForbidden();
        $this->login('kiemnhiem');
        $this->postJson("$url/resolve", $data)->assertOk();
    }

    public function test_multiple_skus_lot_and_rollback(): void
    {
        $this->prepare();
        $this->login('chuyenkho');
        $variant = DB::table('product_variants')->where('sku', 'QA-LOT')->value('id');
        $id = $this->postJson(self::ROOT, ['from_location_id' => 1, 'to_location_id' => 2, 'items' => [['variant_id' => 1, 'requested_qty' => 3], ['variant_id' => $variant, 'requested_qty' => 4, 'lot_id' => 1]]])->assertCreated()->json('data.id');
        $url = self::ROOT.'/'.$id;
        $this->postJson("$url/dispatch")->assertOk();
        $lines = StockTransfer::findOrFail($id)->items->keyBy('variant_id');
        $body = ['version' => 0, 'items' => [['item_id' => $lines[1]->id, 'received_qty' => 3], ['item_id' => $lines[$variant]->id, 'received_qty' => 5]]];
        $this->postJson("$url/receive", $body)->assertUnprocessable();
        $this->assertEquals(0, $lines[1]->refresh()->received_qty);
        $body['items'][1]['received_qty'] = 1;
        $this->postJson("$url/receive", $body)->assertOk();
        $this->postJson("$url/receive", ['version' => 1, 'items' => [['item_id' => $lines[$variant]->id, 'received_qty' => 3]]])->assertOk()->assertJsonPath('data.status','received');
        $this->assertDatabaseHas('inventory_lot_balances',['inventory_balance_id' => DB::table('inventory_balances')->where('stock_location_id',2)->where('variant_id',$variant)->value('id'), 'lot_id' => 1, 'on_hand_qty' => 4]);
    }
}
