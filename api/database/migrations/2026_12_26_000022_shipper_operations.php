<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shipper_shifts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('branch_user_id')->constrained();
            $t->string('state');
            $t->dateTime('started_at');
            $t->dateTime('expires_at');
            $t->dateTime('ended_at')->nullable();
            $t->index(['branch_user_id', 'ended_at']);
        });
        Schema::table('auth_sessions', function (Blueprint $t) {
            $t->foreignId('shipper_staff_id')->nullable()->constrained('branch_users');
        });
        Schema::table('deliveries', function (Blueprint $t) {
            $t->unsignedInteger('version')->default(1);
            $t->dateTime('offered_at')->nullable();
            $t->foreignId('shipper_shift_id')->nullable()->constrained();
            $t->index(['status', 'offered_at']);
        });
        Schema::table('cod_collections', fn (Blueprint $t) => $t->foreignId('shipper_shift_id')->nullable()->constrained());
        Schema::create('shipper_audits', function (Blueprint $t) {
            $t->id();
            $t->foreignId('branch_user_id')->constrained();
            $t->foreignId('shipper_shift_id')->nullable()->constrained();
            $t->foreignId('actor_id')->constrained('users');
            $t->string('action');
            $t->string('note')->nullable();
            $t->dateTime('created_at');
        });
        Schema::table('cod_settlements', function (Blueprint $t) {
            $t->foreignId('resolved_by')->nullable()->constrained('users');
            $t->string('resolution')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('cod_settlements', function (Blueprint $t) {
            $t->dropConstrainedForeignId('resolved_by');
            $t->dropColumn('resolution');
        });
        Schema::dropIfExists('shipper_audits');
        Schema::table('cod_collections', fn (Blueprint $t) => $t->dropConstrainedForeignId('shipper_shift_id'));
        Schema::table('deliveries', function (Blueprint $t) {
            $t->dropIndex(['status', 'offered_at']);
            $t->dropConstrainedForeignId('shipper_shift_id');
            $t->dropColumn(['version', 'offered_at']);
        });
        Schema::table('auth_sessions', fn (Blueprint $t) => $t->dropConstrainedForeignId('shipper_staff_id'));
        Schema::dropIfExists('shipper_shifts');
    }
};
