<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('branch_operations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->constrained();
            $table->foreignId('actor_id')->constrained('users');
            $table->string('kind', 30);
            $table->unsignedBigInteger('ref');
            $table->uuid('operation_key')->unique();
            $table->string('fingerprint', 64);
            $table->json('payload');
            $table->timestamp('created_at');
            $table->index(['branch_id', 'kind', 'ref']);
        });
        if (! DB::table('units')->where('code', 'KG')->exists()) {
            DB::table('units')->insert(['code' => 'KG', 'name' => 'kg', 'allows_fraction' => true, 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('branch_operations');
    }
};
