<?php

declare(strict_types=1);

namespace Tests;

use App\Models\User;
use Database\Seeders\StoreSampleSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

abstract class StoreSampleTestCase extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        if (! extension_loaded('pdo_sqlite')) {
            $this->markTestSkipped('Requires pdo_sqlite.');
        }
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        $this->artisan('migrate')->assertSuccessful();
        $this->seed(StoreSampleSeeder::class);
    }

    protected function login(string $name): void
    {
        $user = User::where('email', $name.'@freshmart.test')->firstOrFail();
        $password = Str::random(20);
        $user->update(['password_hash' => $password]);
        $token = $this->postJson('/api/v1/auth/mobile/login', [
            'email' => $user->email, 'password' => $password,
        ])->assertOk()->json('data.access_token');
        $this->withToken($token);
    }
}
