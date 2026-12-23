<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stock_transfer_items', function (Blueprint $table) {
            $table->decimal('returned_qty', 18, 3)->default(0);
            $table->decimal('lost_qty', 18, 3)->default(0);
        });
        // Earlier terminal decisions covered the whole outstanding balance.
        foreach (['returned', 'lost'] as $status) {
            DB::table('stock_transfer_items')->whereIn('stock_transfer_id', DB::table('stock_transfers')->select('id')->where('status', $status))
                ->update([$status.'_qty' => DB::raw('dispatched_qty - received_qty')]);
        }
    }

    public function down(): void
    {
        if (DB::table('stock_transfer_events')->where('kind', 'split')->exists()) {
            throw new RuntimeException('Không thể bỏ số lượng đã đối chiếu theo SKU.');
        }
        Schema::table('stock_transfer_items', fn (Blueprint $table) => $table->dropColumn(['returned_qty', 'lost_qty']));
    }
};
