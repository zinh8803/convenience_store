<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\ImageResource;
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

    private function seedSkus(): void
    {
        $dates = ['created_at' => now(), 'updated_at' => now()];
        DB::table('branches')->insert($dates + ['code' => 'A', 'name' => 'Shop', 'address' => 'Hanoi', 'timezone' => 'UTC', 'status' => 'active']);
        DB::table('units')->insert($dates + ['code' => 'box', 'name' => 'Box', 'allows_fraction' => false]);
        foreach ([1, 2] as $id) {
            DB::table('product_variants')->insert($dates + [
                'product_id' => 1, 'sku' => 'TEA'.$id, 'name' => 'Tea '.$id, 'unit_id' => 1,
                'default_price' => 1000, 'track_lot' => false, 'track_expiry' => false, 'status' => 'active',
            ]);
            DB::table('branch_products')->insert($dates + ['branch_id' => 1, 'variant_id' => $id, 'is_active' => true]);
        }
    }

    public function test_detail_and_listing_show_the_same_ordered_gallery_per_sku(): void
    {
        $this->seedSkus();
        foreach ([null, 1, 2] as $id) {
            $image = ImageResource::forPath('/tea'.($id ?? 'All').'.jpg');
            $this->postJson('/api/v1/admin/products/1/images', [
                'variant_id' => $id, 'resource_id' => $image->id, 'sort_order' => $id ?? 10,
            ])->assertCreated();
        }
        $url = '/api/v1/branches/1/skus';
        $list = $this->getJson($url)->assertOk()->assertJsonCount(2, 'data')->json('data');
        foreach ($list as $sku) {
            $id = $sku['id'];
            $detail = $this->getJson($url.'/'.$id)->assertOk()->json('data.product.images');
            $this->assertSame(['/tea'.$id.'.jpg', '/teaAll.jpg'], array_column($sku['product']['images'], 'file_path'));
            $this->assertSame($sku['product']['images'], $detail);
        }
    }

    public function test_attach_retries_reuse_links_only_within_the_same_product_and_variant(): void
    {
        $this->seedSkus();
        Product::create(['name' => 'Coffee', 'slug' => 'coffee', 'status' => 'active']);
        $image = $this->upload()->assertCreated()->json('data.id');
        foreach ([[1, null], [1, 1], [1, 2], [2, null]] as [$product, $variant]) {
            $url = "/api/v1/admin/products/{$product}/images";
            $payload = ['resource_id' => $image, 'variant_id' => $variant];
            $id = $this->postJson($url, $payload + ['sort_order' => 5])->assertCreated()->json('data.id');
            $this->postJson($url, $payload)->assertOk()->assertJsonPath('data.id', $id)->assertJsonPath('data.sort_order', 5);
        }
        $this->assertDatabaseCount('resource_links', 4);
    }

    public function test_missing_upload_stops_rollback_before_schema_changes(): void
    {
        $this->app->usePublicPath(Storage::fake('legacy')->path(''));
        $image = $this->upload()->assertCreated()->json('data');
        $this->postJson('/api/v1/admin/products/1/images', ['resource_id' => $image['id']])->assertCreated();
        Storage::disk('local')->delete('images/'.basename($image['file_path']));
        $migration = require database_path('migrations/2026_12_20_000016_share_image_resources.php');
        try {
            $migration->down();
            $this->fail('Rollback must stop if the upload cannot be exported.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('Missing or corrupt upload', $e->getMessage());
        }
        $this->assertFalse(DB::connection()->getSchemaBuilder()->hasTable('product_images'));
        $this->assertDatabaseCount('resource_links', 1);
        $this->assertDatabaseCount('resources', 1);
    }

    public function test_rollback_preserves_uploaded_bytes_for_all_legacy_consumers(): void
    {
        $this->app->usePublicPath(Storage::fake('legacy')->path(''));
        $image = $this->upload()->assertCreated()->json('data');
        $ref = ['resource_id' => $image['id']];
        $this->postJson('/api/v1/admin/products/1/images', $ref)->assertCreated();
        $this->postJson('/api/v1/cms/posts', $ref + ['title' => 'Tea', 'slug' => 'tea', 'content' => 'Tea'])->assertCreated();
        $this->postJson('/api/v1/cms/banners', $ref + ['title' => 'Tea', 'placement' => 'home'])->assertCreated();
        $migration = require database_path('migrations/2026_12_20_000016_share_image_resources.php');
        $migration->down();
        $path = DB::table('product_images')->value('file_path');
        $this->assertSame('/catalog-images/'.basename($image['file_path']), $path);
        $this->assertSame($path, DB::table('posts')->value('cover_path'));
        $this->assertSame($path, DB::table('banners')->value('image_path'));
        $this->assertFileEquals(Storage::disk('local')->path('images/'.basename($path)), public_path(ltrim($path, '/')));
    }

    public function test_variant_belongs_to_the_target_product(): void
    {
        $this->seedSkus();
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
