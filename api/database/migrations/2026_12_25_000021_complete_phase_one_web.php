<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('posts', fn (Blueprint $t) => $t->json('featured_variant_ids')->nullable());
        Schema::table('returns', fn (Blueprint $t) => $t->string('proof_path')->nullable());
        Schema::table('orders', function (Blueprint $t) {
            $t->timestamp('packed_at')->nullable();
            $t->foreignId('packed_by')->nullable()->constrained('users');
        });
        Schema::create('order_support_requests', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained()->restrictOnDelete();
            $t->string('message', 500);
            $t->string('reply', 500)->nullable();
            $t->foreignId('answered_by')->nullable()->constrained('users');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_support_requests');
        Schema::table('orders', function (Blueprint $t) {
            $t->dropConstrainedForeignId('packed_by');
            $t->dropColumn('packed_at');
        });
        Schema::table('returns', fn (Blueprint $t) => $t->dropColumn('proof_path'));
        Schema::table('posts', fn (Blueprint $t) => $t->dropColumn('featured_variant_ids'));
    }
};
