<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ImageLibraryTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        if (! extension_loaded('pdo_sqlite')) {
            $this->markTestSkipped('Enable pdo_sqlite for isolated image tests.');
        }
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        $this->artisan('migrate')->assertSuccessful();
        Storage::fake('local');
        $login = ['email' => 'images@example.com', 'password' => 'test-password'];
        $user = User::create(['email' => $login['email'], 'password_hash' => $login['password'], 'name' => 'Admin', 'status' => 'active']);
        $user->globalRoles()->attach(Role::create(['name' => 'Admin', 'code' => 'chain_admin', 'scope_type' => 'global']));
        $this->withToken($this->postJson('/api/v1/auth/mobile/login', $login)->assertOk()->json('data.access_token'));
        Product::create(['name' => 'Tea', 'slug' => 'tea', 'status' => 'active']);
    }

    private function upload()
    {
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+a1XkAAAAASUVORK5CYII=');

        return $this->postJson('/api/v1/admin/resources', [
            'image' => UploadedFile::fake()->createWithContent('tea.png', $png),
        ]);
    }

    public function test_upload_once_reuse_across_catalog_and_cms_and_detach_independently(): void
    {
        $image = $this->upload()->assertCreated()->json('data');
        $this->upload()->assertOk()->assertJsonPath('data.id', $image['id']);
        $this->assertCount(1, Storage::disk('local')->allFiles());
        $this->get($image['file_path'])->assertOk()->assertHeader('Content-Type', 'image/png');
        $ref = ['resource_id' => $image['id']];
        $catalog = '/api/v1/admin/products/1/images';
        $link = $this->postJson($catalog, $ref + ['alt_text' => 'Green tea'])->assertCreated()->json('data.id');
        $this->getJson('/api/v1/admin/products/1')->assertOk()->assertJsonPath('data.images.0.file_path', $image['file_path']);
        $this->postJson('/api/v1/cms/banners', $ref + ['title' => 'Tea', 'placement' => 'home'])
            ->assertCreated()->assertJsonPath('data.image_path', $image['file_path']);
        $this->postJson('/api/v1/cms/posts', $ref + ['title' => 'Tea', 'slug' => 'tea', 'content' => 'Tea time'])
            ->assertCreated()->assertJsonPath('data.cover_path', $image['file_path']);
        $this->getJson('/api/v1/admin/resources')->assertOk()->assertJsonPath('data.0.links_count', 3);
        $this->patchJson('/api/v1/cms/posts/1', ['title' => 'New'])->assertOk()->assertJsonPath('data.cover_path', $image['file_path']);
        $this->patchJson('/api/v1/cms/posts/1', ['resource_id' => null])->assertOk()->assertJsonPath('data.cover_path', null);
        $this->deleteJson('/api/v1/admin/products/2/images/'.$link)->assertNotFound();
        $this->deleteJson($catalog.'/'.$link)->assertNoContent();
        $this->assertDatabaseCount('resource_links', 1);
        $this->getJson('/api/v1/cms/banners')->assertOk()->assertJsonPath('data.0.image_path', $image['file_path']);
        $this->deleteJson('/api/v1/cms/banners/1')->assertNoContent();
        $this->assertDatabaseCount('resource_links', 0);
        $this->assertDatabaseCount('resources', 1);
    }

    public function test_legacy_paths_are_shared_and_replacing_a_banner_only_changes_its_link(): void
    {
        $this->postJson('/api/v1/cms/banners', ['title' => 'Tea', 'placement' => 'home', 'image_path' => '/tea.jpg'])->assertCreated();
        $this->postJson('/api/v1/cms/posts', ['title' => 'Tea', 'slug' => 'tea', 'content' => 'Content', 'cover_path' => '/tea.jpg'])->assertCreated();
        $this->assertDatabaseCount('resources', 1);
        $this->assertDatabaseCount('resource_links', 2);
        $image = $this->upload()->assertCreated()->json('data');
        $this->patchJson('/api/v1/cms/banners/1', ['resource_id' => $image['id']])->assertOk()->assertJsonPath('data.image_path', $image['file_path']);
        $this->getJson('/api/v1/cms/posts/1')->assertOk()->assertJsonPath('data.cover_path', '/tea.jpg');
        $this->assertDatabaseCount('resource_links', 2);
    }

    public function test_variant_belongs_to_the_target_product(): void
    {
        $dates = ['created_at' => now(), 'updated_at' => now()];
        DB::table('units')->insert($dates + ['code' => 'box', 'name' => 'Box', 'allows_fraction' => false]);
        DB::table('product_variants')->insert($dates + ['product_id' => 1, 'sku' => 'TEA', 'name' => 'Box', 'unit_id' => 1, 'default_price' => 1000, 'track_lot' => false, 'track_expiry' => false, 'status' => 'active']);
        Product::create(['name' => 'Coffee', 'slug' => 'coffee', 'status' => 'active']);
        $payload = ['resource_id' => $this->upload()->assertCreated()->json('data.id'), 'variant_id' => 1];
        $this->postJson('/api/v1/admin/products/2/images', $payload)->assertUnprocessable();
        $this->postJson('/api/v1/admin/products/1/images', $payload)->assertCreated();
        $this->assertDatabaseCount('resource_links', 1);
    }

    public function test_invalid_upload_and_invalid_references_are_rejected(): void
    {
        $this->postJson('/api/v1/admin/resources', ['image' => UploadedFile::fake()->createWithContent('fake.png', 'invalid')])->assertUnprocessable();
        $this->postJson('/api/v1/admin/products/1/images', ['resource_id' => 999])->assertUnprocessable();
        $this->postJson('/api/v1/cms/banners', ['title' => 'Tea', 'placement' => 'home'])->assertUnprocessable();
        $this->assertDatabaseCount('resources', 0);
    }

    public function test_migration_deduplicates_legacy_paths_and_rolls_back(): void
    {
        $migration = require database_path('migrations/2026_12_20_000016_share_image_resources.php');
        $migration->down();
        $dates = ['created_at' => now(), 'updated_at' => now()];
        DB::table('product_images')->insert($dates + ['id' => 7, 'product_id' => 1, 'file_path' => '/tea.jpg', 'alt_text' => 'Tea', 'sort_order' => 3]);
        DB::table('banners')->insert($dates + ['title' => 'Tea', 'placement' => 'home', 'image_path' => '/tea.jpg', 'status' => 'active', 'sort_order' => 1]);
        DB::table('posts')->insert($dates + ['title' => 'Tea', 'slug' => 'tea', 'author_id' => 1, 'cover_path' => '/tea.jpg', 'status' => 'draft', 'content' => 'Tea']);
        $migration->up();
        $this->assertDatabaseCount('resources', 1);
        $this->assertDatabaseCount('resource_links', 3);
        $this->assertDatabaseHas('resource_links', ['id' => 7, 'sort_order' => 3, 'alt_text' => 'Tea']);
        $migration->down();
        $this->assertDatabaseHas('product_images', ['id' => 7, 'file_path' => '/tea.jpg']);
        $this->assertDatabaseHas('posts', ['cover_path' => '/tea.jpg']);
        $this->assertDatabaseHas('banners', ['image_path' => '/tea.jpg']);
    }
}
