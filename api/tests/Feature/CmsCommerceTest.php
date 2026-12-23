<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Support\Str;
use Tests\StoreSampleTestCase;

class CmsCommerceTest extends StoreSampleTestCase
{
    public function test_draft_schedule_publication_moderation_and_archive(): void
    {
        $this->login('admin');
        $category = $this->postJson('/api/v1/cms/categories', [
            'name' => 'News', 'slug' => 'news', 'status' => 'active',
        ])->assertCreated()->json('data.id');
        $id = $this->postJson('/api/v1/cms/posts', [
            'title' => 'New', 'slug' => 'new', 'content' => 'Draft', 'post_category_id' => $category,
            'status' => 'draft',
        ])->assertCreated()->json('data.id');
        $edit = '/api/v1/cms/posts/'.$id;
        $public = '/api/v1/posts/new';
        $this->getJson($public)->assertNotFound();
        $this->patchJson($edit, ['content' => 'Final'])->assertOk();
        $this->postJson($edit.'/publish', ['published_at' => now()->addDay()->toIso8601String()])->assertOk();
        $this->getJson($public)->assertNotFound();
        $this->getJson('/api/v1/home')->assertJsonMissing(['slug' => 'new']);
        $this->postJson($edit.'/publish')->assertOk();
        $this->getJson($public)->assertOk()->assertJsonPath('data.content', 'Final');
        $this->login('khach');
        $this->postJson($edit.'/archive')->assertForbidden();
        $comment = $this->postJson("/api/v1/posts/$id/comments", ['content' => 'Reader feedback'])
            ->assertCreated()->assertJsonPath('data.status', 'pending')->json('data.id');
        $this->getJson($public)->assertJsonCount(0, 'data.comments');
        $moderate = "/api/v1/cms/comments/$comment/moderate";
        $this->patchJson($moderate, ['status' => 'approved'])->assertForbidden();
        $this->login('admin');
        $this->patchJson($moderate, ['status' => 'approved'])->assertOk();
        $this->getJson($public)->assertJsonPath('data.comments.0.content', 'Reader feedback');
        $this->patchJson($moderate, ['status' => 'hidden'])->assertOk();
        $this->getJson($public)->assertJsonCount(0, 'data.comments');
        $this->postJson($edit.'/archive')->assertOk();
        $this->getJson($public)->assertNotFound();
        $this->getJson('/api/v1/posts')->assertJsonMissing(['slug' => 'new']);
    }

    public function test_banner_visibility_and_static_page_publication(): void
    {
        $this->login('admin');
        $id = $this->postJson('/api/v1/cms/banners', [
            'title' => 'QA banner', 'image_path' => '/sample/editorial_lunch.svg',
            'placement' => 'hero', 'status' => 'active',
        ])->assertCreated()->json('data.id');
        $this->getJson('/api/v1/home')->assertOk()->assertJsonFragment(['title' => 'QA banner']);
        $this->patchJson("/api/v1/cms/banners/$id", ['status' => 'inactive'])->assertOk();
        $this->getJson('/api/v1/home')->assertJsonMissing(['title' => 'QA banner']);
        $this->deleteJson("/api/v1/cms/banners/$id")->assertNoContent();
        $page = $this->postJson('/api/v1/cms/pages', [
            'title' => 'Help', 'slug' => 'help', 'content' => 'Help page', 'status' => 'draft',
        ])->assertCreated()->json('data.id');
        $this->getJson('/api/v1/pages/help')->assertNotFound();
        $this->patchJson("/api/v1/cms/pages/$page", [
            'status' => 'published', 'published_at' => now()->subMinute()->toIso8601String(),
        ])->assertOk();
        $this->getJson('/api/v1/pages/help')->assertOk()->assertJsonPath('data.content', 'Help page');
    }

    public function test_branch_carts_coupon_idempotency_and_cancellation(): void
    {
        $this->login('khach');
        $this->getJson('/api/v1/admin/orders')->assertForbidden();
        $this->getJson('/api/v1/branches')->assertJsonCount(3, 'data');
        $first = $this->postJson('/api/v1/carts', ['branch_id' => 1])->assertCreated()->json('data.id');
        $second = $this->postJson('/api/v1/carts', ['branch_id' => 2])->assertCreated()->json('data.id');
        $this->putJson("/api/v1/carts/$first/items/1", ['quantity' => 1])->assertOk();
        $this->getJson("/api/v1/carts/$second")->assertJsonCount(0, 'data.items');
        $quote = "/api/v1/carts/$first/quote";
        $this->postJson($quote, ['coupon_code' => 'INVALID'])->assertUnprocessable();
        $body = ['cart_id' => $first, 'fulfillment_type' => 'pickup', 'coupon_code' => 'FRESH10', 'payment_method' => 'cod'];
        $this->postJson($quote, $body)->assertOk()->assertJsonPath('data.grand_total_vnd', 31500);
        $this->withHeader('Idempotency-Key', (string) Str::uuid());
        $id = $this->postJson('/api/v1/orders', $body)->assertCreated()->assertJsonPath('data.total_vnd', 31500)->json('data.id');
        $this->postJson('/api/v1/orders', $body)->assertSuccessful()->assertJsonPath('data.id', $id);
        $this->postJson('/api/v1/orders', array_replace($body, ['payment_method' => 'bank_transfer']))->assertConflict();
        $this->assertDatabaseCount('orders', 3);
        $this->postJson("/api/v1/orders/$id/cancel")->assertOk()->assertJsonPath('data.state', 'cancelled');
        $this->assertDatabaseHas('inventory_balances', ['stock_location_id' => 1, 'variant_id' => 1, 'reserved_qty' => 0]);
    }
}
