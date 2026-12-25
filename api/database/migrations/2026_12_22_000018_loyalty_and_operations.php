<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $t) {
            $t->unsignedInteger('redeemed_points')->default(0);
            $t->unsignedTinyInteger('earn_rate')->nullable();
        });
        Schema::table('order_items', fn (Blueprint $t) => $t->unsignedInteger('points_used')->default(0));
        Schema::table('products', fn (Blueprint $t) => $t->json('specifications')->nullable());
        Schema::table('branch_products', fn (Blueprint $t) => $t->decimal('safety_stock', 16, 3)->default(0));
        foreach ([['BRONZE', 'Đồng', 0], ['SILVER', 'Bạc', 3000000], ['GOLD', 'Vàng', 10000000]] as $i => [$code,$name,$min]) {
            DB::table('membership_tiers')->insertOrIgnore(['code' => $code, 'name' => $name, 'rank' => $i + 1, 'minimum_qualified_spend' => $min, 'status' => 'active', 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        Schema::table('orders', fn (Blueprint $t) => $t->dropColumn(['redeemed_points', 'earn_rate']));
        Schema::table('order_items', fn (Blueprint $t) => $t->dropColumn('points_used'));
        Schema::table('products', fn (Blueprint $t) => $t->dropColumn('specifications'));
        Schema::table('branch_products', fn (Blueprint $t) => $t->dropColumn('safety_stock'));
    }
};
