<?php

namespace Tests\Feature;

use App\Models\Notification;
use Database\Seeders\BranchStaffSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\StoreSampleTestCase;

final class PhaseOneWebTest extends StoreSampleTestCase
{
    public function test_review_and_featured_products(): void
    {
        $this->login('admin');
        $url = '/api/v1/cms/posts';
        $id = $this->postJson($url, ['title' => 'News', 'slug' => 'new-link', 'content' => 'Sample', 'status' => 'review', 'featured_variant_ids' => [1, 2]])->assertCreated()->json('data.id');
        $this->getJson('/api/v1/posts/new-link')->assertNotFound();
        $this->patchJson("$url/$id", ['featured_variant_ids' => [999999]])->assertUnprocessable();
        $this->postJson("$url/$id/publish")->assertOk();
        $this->getJson('/api/v1/posts/new-link')->assertOk()->assertJsonPath('data.featured_variant_ids', ['1', '2']);
        $this->postJson("$url/$id/archive")->assertOk();
        $this->getJson('/api/v1/posts/new-link')->assertNotFound();
    }

    public function test_price_history(): void
    {
        $this->login('admin');
        $url = '/api/v1/admin/branches/1/variants/1/prices';
        $before = count($this->getJson($url)->assertOk()->json('data'));
        $this->postJson($url, ['price' => 12345, 'starts_at' => now()->toIso8601String()])->assertCreated();
        $input = ['price' => 23456, 'starts_at' => now()->addDay()->toIso8601String()];
        $this->postJson($url, $input)->assertUnprocessable();
        $this->postJson($url, $input + ['replace_current' => true])->assertSuccessful();
        $this->getJson($url)->assertJsonCount($before + 2, 'data');
    }

    public function test_support_and_pack(): void
    {
        $this->seed(BranchStaffSeeder::class);
        $this->login('khach');
        $url = '/api/v1/orders/2/support';
        $req = ['message' => 'Time?'];
        $id = $this->postJson($url, $req)->assertCreated()->json('data.id');
        $this->postJson($url, $req)->assertConflict();
        $url = '/api/v1/admin/orders/2';
        $reply = ['request_id' => $id, 'reply' => 'Soon'];
        $this->login('don.fm01');
        $this->postJson($url.'/support', $reply)->assertForbidden();
        $this->postJson($url.'/pack')->assertForbidden();
        $this->login('don.fm02');
        $this->postJson($url.'/support', $reply)->assertOk();
        $this->postJson($url.'/support', $reply)->assertConflict();
        $this->postJson($url.'/pack')->assertConflict();
        foreach (['confirmed', 'preparing'] as $status) {
            $this->postJson($url.'/status', compact('status'))->assertOk();
        }
        $this->postJson($url.'/pack')->assertOk();
        $this->postJson($url.'/pack')->assertConflict();
        $this->login('baocao.fm02');
        $this->getJson('/api/v1/admin/sales-report?branch_id=1')->assertForbidden();
        $this->getJson('/api/v1/admin/sales-report?branch_id=2&from=2021-01-01')->assertOk();
    }

    public function test_private_return_evidence(): void
    {
        Storage::fake('local');
        $this->login('khach');
        $file = UploadedFile::fake()->createWithContent('proof.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aLKoAAAAASUVORK5CYII='));
        $id = $this->postJson('/api/v1/returns', ['order_id' => 1, 'reason' => 'Damaged', 'items' => [['order_item_id' => 1, 'quantity' => 1]], 'proof' => $file])->assertCreated()->assertJsonMissingPath('data.proof_path')->json('data.id');
        $url = "/api/v1/admin/returns/$id/proof";
        $this->getJson($url)->assertForbidden();
        $this->login('admin');
        $this->getJson($url)->assertOk();
    }

    public function test_branch_dispatch(): void
    {
        $this->seed(BranchStaffSeeder::class);
        $this->login('quanly.fm02');
        $url = '/api/v1/admin/deliveries';
        $this->getJson($url.'/staff?branch_id=1')->assertForbidden();
        $staff = $this->getJson($url.'/staff?branch_id=2')->assertOk()->json('data.0.id');
        $this->assertNotEmpty($staff);
        $this->postJson('/api/v1/admin/orders/2/status', ['status' => 'confirmed'])->assertOk();
        $delivery = $this->getJson($url)->assertOk()->json('data.0.id');
        $assign = "$url/$delivery/assign";
        $this->login('quanly.fm01');
        $this->postJson($assign, ['branch_user_id' => $staff])->assertForbidden();
        $this->login('quanly.fm02');
        $this->postJson($assign, ['branch_user_id' => $staff])->assertOk();
        $this->login('shipper.fm02');
        $this->getJson($url)->assertOk()->assertJsonPath('data.0.can_deliver', true);
        $this->getJson($url.'/staff?branch_id=2')->assertForbidden();
    }

    public function test_checkout_recovery_is_scoped_to_the_customer(): void
    {
        $this->login('khach');
        $cart = $this->postJson('/api/v1/carts', ['branch_id' => 1])->json('data.id');
        $this->putJson("/api/v1/carts/$cart/items/1", ['quantity' => 1, 'version' => 1])->assertOk();
        $body = ['cart_id' => $cart, 'version' => 2, 'fulfillment_type' => 'pickup', 'payment_method' => 'gateway', 'payment_provider' => 'local_simulator'];
        $url = '/api/v1/orders/lookup';
        $this->withHeader('Idempotency-Key', (string) Str::uuid());
        $this->getJson($url)->assertNotFound();
        $order = $this->postJson('/api/v1/orders', $body)->assertCreated()->json('data.id');
        $this->getJson($url)->assertOk()->assertJsonPath('data.id', (string) $order);
        $this->login('admin');
        $this->getJson($url)->assertNotFound();
    }

    public function test_unused_campaign_can_be_removed_without_turning_it_into_an_automatic_offer(): void
    {
        $this->login('admin');
        $root = '/api/v1/admin';
        $data = ['name' => 'Scoped', 'type' => 'item_discount', 'discount_type' => 'percent', 'discount_value' => 5, 'starts_at' => now()->toIso8601String(), 'ends_at' => now()->addDay()->toIso8601String(), 'branch_ids' => [1, 2]];
        $id = $this->postJson("$root/promotions", $data)->assertCreated()->json('data.id');
        $promo = "$root/promotions/$id";
        $code = $this->postJson("$root/coupons", ['promotion_id' => $id, 'code' => 'QA-ONE'])->assertCreated()->json('data.id');
        $coupon = "$root/coupons/$code";
        $this->seed(BranchStaffSeeder::class);
        $this->login('quanly.fm01');
        foreach ([$promo, $coupon] as $path) {
            $this->patchJson($path, ['status' => 'inactive'])->assertForbidden();
            $this->deleteJson($path)->assertForbidden();
        }
        $this->login('admin');
        $this->deleteJson($coupon)->assertUnprocessable();
        $this->patchJson($coupon, ['usage_limit' => 0])->assertUnprocessable();
        $this->patchJson($coupon, ['status' => 'inactive', 'usage_limit' => 3, 'usage_limit_per_customer' => 2])->assertOk()->assertJsonPath('data.usage_limit', 3);
        $this->deleteJson($coupon)->assertUnprocessable();
        $this->patchJson($promo, ['status' => 'inactive'])->assertOk();
        $this->deleteJson($promo)->assertUnprocessable();
        $this->deleteJson($coupon)->assertNoContent();
        $this->deleteJson($promo)->assertNoContent();
        $this->assertDatabaseMissing('promotion_branches', ['promotion_id' => $id]);
    }

    public function test_worker_interruption_rolls_back_notification_and_retries_once(): void
    {
        $this->artisan('store:process')->assertSuccessful();
        $this->login('khach');
        $cart = $this->postJson('/api/v1/carts', ['branch_id' => 1])->json('data.id');
        $this->putJson("/api/v1/carts/$cart/items/1", ['quantity' => 1])->assertOk();
        $this->postJson('/api/v1/orders', ['cart_id' => $cart, 'payment_method' => 'cod', 'fulfillment_type' => 'pickup', 'coupon_code' => 'FRESH10'])->assertCreated();
        $this->login('admin');
        $this->patchJson('/api/v1/admin/coupons/1', ['status' => 'inactive'])->assertOk();
        $this->deleteJson('/api/v1/admin/coupons/1')->assertUnprocessable();
        $before = Notification::count();
        $fail = true;
        Notification::created(function () use (&$fail) {
            if ($fail) {
                $fail = false;
                throw new \RuntimeException('QA interrupted');
            }
        });
        $this->artisan('store:process')->assertSuccessful();
        $this->assertFalse($fail);
        $this->assertDatabaseHas('outbox_events', ['status' => 'pending', 'attempts' => 1]);
        $this->assertDatabaseCount('notifications', $before);
        $this->artisan('store:process')->assertSuccessful();
        $this->assertDatabaseCount('notifications', $before);
        $this->travel(1)->minutes();
        $this->artisan('store:process')->assertSuccessful();
        $count = Notification::count();
        $this->assertSame($before + 1, $count);
        $this->artisan('store:process')->assertSuccessful();
        $this->assertDatabaseCount('notifications', $count);
    }
}
