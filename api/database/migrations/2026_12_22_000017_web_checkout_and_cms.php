<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('carts', fn (Blueprint $t) => $t->unsignedBigInteger('version')->default(1));
        Schema::table('cart_items', fn (Blueprint $t) => $t->string('note')->nullable());
        Schema::table('order_items', fn (Blueprint $t) => $t->string('note')->nullable());
        Schema::table('banners', fn (Blueprint $t) => $t->foreignId('branch_id')->nullable()->constrained()->restrictOnDelete());
        Schema::create('post_revisions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('post_id')->constrained()->cascadeOnDelete();
            $t->json('snapshot');
            $t->timestamps();
        });
        Schema::create('comment_reports', function (Blueprint $t) {
            $t->id();
            $t->foreignId('comment_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained();
            $t->string('reason');
            $t->timestamp('resolved_at')->nullable();
            $t->timestamps();
            $t->unique(['comment_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('comment_reports');
        Schema::dropIfExists('post_revisions');
        Schema::table('banners', fn (Blueprint $t) => $t->dropConstrainedForeignId('branch_id'));
        Schema::table('order_items', fn (Blueprint $t) => $t->dropColumn('note'));
        Schema::table('cart_items', fn (Blueprint $t) => $t->dropColumn('note'));
        Schema::table('carts', fn (Blueprint $t) => $t->dropColumn('version'));
    }
};
