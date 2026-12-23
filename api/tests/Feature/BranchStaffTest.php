<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\BranchStaffSeeder;
use Tests\StoreSampleTestCase;

final class BranchStaffTest extends StoreSampleTestCase
{
    public function test_samples_keep_credentials_and_limit_assignments(): void
    {
        $this->seed(BranchStaffSeeder::class);
        $hash = User::where('email', 'kho.fm01@freshmart.test')->firstOrFail()->password_hash;
        $this->seed(BranchStaffSeeder::class);
        $this->assertSame($hash, User::where('email', 'kho.fm01@freshmart.test')->firstOrFail()->password_hash);
        $this->assertDatabaseCount('branch_users', 34);
        $this->assertDatabaseCount('users', 34);
        $this->assertDatabaseCount('user_global_roles', 1);
        $this->login('kiemnhiem');
        $this->getJson('/api/v1/admin/sales-report')->assertJsonCount(2, 'data');
        $this->getJson('/api/v1/admin/sales-report?branch_id=3')->assertForbidden();
        $this->postJson('/api/v1/admin/inventory/stock-counts', ['stock_location_id' => 2])->assertForbidden();
        $this->login('chuyenkho');
        $this->postJson('/api/v1/admin/inventory/transfers', ['from_location_id' => 1, 'to_location_id' => 2, 'items' => [['variant_id' => 1, 'requested_qty' => 1]]])->assertCreated();
        $this->postJson('/api/v1/admin/inventory/transfers', ['from_location_id' => 1, 'to_location_id' => 3])->assertForbidden();
        $this->getJson('/api/v1/admin/payments')->assertForbidden();
    }
}
