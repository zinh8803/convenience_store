<?php

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $permission = Permission::firstOrCreate(['code' => 'admin.partners.reconcile'], ['name' => 'Đối soát lô']);
        $role = Role::where(['code' => 'qa_doisoat', 'scope_type' => 'branch', 'name' => 'Mẫu · Đối soát'])->first();
        if ($role && $role->permissions()->orderBy('permissions.code')->pluck('permissions.code')->all() === ['admin.payments.events', 'admin.payments.index']) {
            $role->permissions()->attach($permission);
        }
        Schema::create('partner_channels', function (Blueprint $t) {
            $t->id();
            $t->foreignId('branch_id')->constrained();
            $t->string('provider', 40);
            $t->boolean('enabled');
            $t->foreignId('actor_id')->constrained('users');
            $t->timestamps();
            $t->unique(['branch_id', 'provider']);
        });
        Schema::create('partner_batches', function (Blueprint $t) {
            $t->id();
            $t->foreignId('branch_id')->constrained();
            $t->string('provider', 40);
            $t->string('code', 60);
            $t->string('digest', 64);
            $t->foreignId('actor_id')->constrained('users');
            $t->bigInteger('net');
            $t->timestamps();
            $t->unique(['branch_id', 'provider', 'code']);
        });
        Schema::create('partner_entries', function (Blueprint $t) {
            $t->id();
            $t->foreignId('branch_id')->constrained();
            $t->foreignId('batch_id')->nullable()->constrained('partner_batches');
            $t->string('provider', 40);
            $t->string('kind', 20);
            $t->string('reference', 100);
            $t->bigInteger('amount');
            $t->bigInteger('expected')->nullable();
            $t->bigInteger('fee')->default(0);
            $t->string('issue', 40)->nullable();
            $t->foreignId('owner_id')->nullable()->constrained('users');
            $t->string('resolution')->nullable();
            $t->timestamp('resolved_at')->nullable();
            $t->timestamps();
            $t->unique(['branch_id', 'provider', 'kind', 'reference'], 'partner_ref');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('partner_entries');
        Schema::dropIfExists('partner_batches');
        Schema::dropIfExists('partner_channels');
    }
};
