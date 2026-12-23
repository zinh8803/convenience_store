<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cashier_shifts', function (Blueprint $t) {
            $t->unsignedBigInteger('version')->default(1);
            $t->json('basket')->nullable();
            $t->string('pair_hash', 64)->nullable()->unique();
            $t->timestamp('pair_until')->nullable();
            $t->string('display_hash', 64)->nullable()->unique();
            $t->string('variance_reason')->nullable();
            $t->foreignId('approved_by')->nullable()->constrained('users');
            $t->string('approval_note')->nullable();
        });
        Schema::create('pos_operations', function (Blueprint $t) {
            $t->id();
            $t->uuid('operation_key')->unique();
            $t->foreignId('actor_id')->constrained('users');
            $t->foreignId('pos_terminal_id')->constrained();
            $t->foreignId('cashier_shift_id')->nullable()->constrained();
            $t->string('action', 32);
            $t->string('fingerprint', 64);
            $t->timestamp('created_at');
        });
        Schema::create('pos_receipts', function (Blueprint $t) {
            $t->foreignId('order_id')->primary()->constrained();
            $t->foreignId('cashier_shift_id')->constrained();
            $t->json('snapshot');
            $t->string('reference')->nullable()->unique();
            $t->timestamp('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pos_receipts');
        Schema::dropIfExists('pos_operations');
        Schema::table('cashier_shifts', function (Blueprint $t) {
            $t->dropConstrainedForeignId('approved_by');
            $t->dropUnique(['pair_hash']);
            $t->dropUnique(['display_hash']);
            $t->dropColumn(['version', 'basket', 'pair_hash', 'pair_until', 'display_hash', 'variance_reason', 'approval_note']);
        });
    }
};
