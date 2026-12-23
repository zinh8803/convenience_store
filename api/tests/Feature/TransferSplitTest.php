<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\StockTransfer;
use Database\Seeders\BranchOperationsSeeder;
use Database\Seeders\BranchStaffSeeder;
use Database\Seeders\TransferSplitSeeder;
use Illuminate\Support\Facades\DB;
use Tests\StoreSampleTestCase;

final class TransferSplitTest extends StoreSampleTestCase
{
    private const BASE = '/api/v1/admin/inventory/transfers/';

    private function prepare(): void
    {
        foreach ([BranchStaffSeeder::class, BranchOperationsSeeder::class, TransferSplitSeeder::class, TransferSplitSeeder::class] as $seeder) {
            $this->seed($seeder);
        }
        $this->assertDatabaseCount('stock_transfers', 12);
    }

    private function payload(StockTransfer $transfer): array
    {
        $items = [];
        foreach ($transfer->items->sortBy('id')->values() as $i => $item) {
            [$resume,$return,$loss] = [[3, 2, 1], [0, 4, 0], [0, 0, 3]][$i];
            $items[] = ['item_id' => $item->id, 'resume_qty' => $resume, 'returned_qty' => $return, 'lost_qty' => $loss];
        }

        return ['decision' => 'split', 'version' => 1, 'items' => $items, 'note' => 'QA'];
    }

    private function balance($location, $item): float
    {
        $balance = DB::table('inventory_balances')->where(['stock_location_id' => $location, 'variant_id' => $item->variant_id])->first();

        return (float) ($item->lot_id ? DB::table('inventory_lot_balances')->where(['inventory_balance_id' => $balance->id, 'lot_id' => $item->lot_id])->value('on_hand_qty') : $balance->on_hand_qty);
    }

    public function test_split_each_branch_and_role(): void
    {
        $this->prepare();
        foreach ([1, 2, 3] as $from) {
            $to = $from % 3 + 1;
            $ticket = StockTransfer::where('code', "QA-FM0$from-SPLIT")->firstOrFail();
            $url = self::BASE.$ticket->id;
            $body = $this->payload($ticket);
            $items = $ticket->items->sortBy('id')->values();
            foreach ($items as $i => $line) {
                $before[$i] = $this->balance($from, $line);
                $dest[$i] = $this->balance($to, $line);
            }
            foreach (['xem', 'don', 'kho', 'duyet', 'thungan', 'hoan', 'doisoat', 'baocao', 'shipper'] as $role) {
                $this->login("$role.fm0$from");
                $this->postJson("$url/resolve", $body)->assertForbidden();
            }
            foreach (['chuyenkho', "quanly.fm0$to", 'quanly.fm0'.($to % 3 + 1)] as $staff) {
                $this->login($staff);
                $this->postJson("$url/resolve", $body)->assertForbidden();
            }
            $this->login("quanly.fm0$from");
            $this->postJson("$url/resolve", $body)->assertOk()->assertJsonPath('data.status', 'partial');
            $this->postJson("$url/resolve", $body)->assertConflict();
            $this->assertEquals(2, $ticket->events()->count());
            $doc = $ticket->inventoryDocuments()->latest('id')->firstOrFail();
            $this->assertEquals(2, $doc->items()->count());
            foreach ($items as $i => $line) {
                $line->refresh();
                $this->assertEquals($body['items'][$i]['returned_qty'], $line->returned_qty);
                $this->assertEquals($body['items'][$i]['lost_qty'], $line->lost_qty);
                $this->assertEquals($before[$i] + $line->returned_qty, $this->balance($from, $line));
                $this->assertEquals($dest[$i], $this->balance($to, $line));
            }
            $this->login("quanly.fm0$to");
            $receive = fn ($i, $qty) => ['version' => 2, 'items' => [['item_id' => $items[$i]->id, 'received_qty' => $qty]]];
            $this->postJson("$url/receive", $receive(2, 1))->assertUnprocessable();
            $this->postJson("$url/receive", $receive(0, 4))->assertUnprocessable();
            $this->postJson("$url/receive", $receive(0, 3))->assertOk()->assertJsonPath('data.status', 'reconciled');
            $this->assertEquals($dest[0] + 3, $this->balance($to, $items[0]));
            foreach ($items as $line) {
                $line->refresh();
                $this->assertEquals($line->dispatched_qty, $line->received_qty + $line->lost_qty + $line->returned_qty);
            }
        }
    }

    public function test_invalid_lines_roll_back_and_repeat_shortage_preserves_settled_quantities(): void
    {
        $this->prepare();
        $ticket = StockTransfer::where('code', 'QA-FM01-SPLIT')->firstOrFail();
        $body = $this->payload($ticket);
        $url = self::BASE.$ticket->id;
        $this->login('kiemnhiem');
        $lines = $body['items'];
        foreach ([['version' => 2], ['items' => array_slice($lines, 0, 2)], ['note' => ''], ['decision' => 'loss']] as $case) {
            $this->postJson("$url/resolve", $case + $body)->assertStatus(isset($case['version']) ? 409 : 422);
        }
        foreach ([['item_id' => 99999], ['item_id' => $lines[0]['item_id']], ['lost_qty' => 4], ['lost_qty' => 2], ['lost_qty' => -1], ['lost_qty' => 2.5, 'resume_qty' => 0.5], ['lost_qty' => 2.9999, 'returned_qty' => 0.0001]] as $bad) {
            $this->postJson("$url/resolve", array_replace_recursive($body, ['items' => [2 => $bad]]))->assertUnprocessable();
        }
        $this->assertEquals(0, $ticket->items()->sum('returned_qty'));
        $this->assertEquals(0, $ticket->items()->sum('lost_qty'));
        $this->assertEquals(1, $ticket->events()->count());
        $this->assertEquals(2, $ticket->inventoryDocuments()->count());
        $this->postJson("$url/resolve", $body)->assertOk();
        $this->login('quanly.fm02');
        $this->postJson("$url/receive", ['version' => 2, 'items' => [['item_id' => $lines[0]['item_id'], 'received_qty' => 1]], 'report_shortage' => true, 'note' => 'Still missing'])->assertOk();
        $this->login('quanly.fm01');
        $this->postJson("$url/resolve", ['decision' => 'split', 'version' => 3, 'note' => 'Final', 'items' => [['item_id' => $lines[0]['item_id'], 'resume_qty' => 0, 'returned_qty' => 1, 'lost_qty' => 1]]])->assertOk()->assertJsonPath('data.status', 'reconciled');
        $this->assertDatabaseHas('stock_transfer_items',['id' => $lines[0]['item_id'], 'received_qty' => 3, 'returned_qty' => 3, 'lost_qty' => 2]);
    }
}
