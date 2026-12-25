<?php

declare(strict_types=1);

namespace Tests\Acceptance;

use Illuminate\Support\Facades\DB;
use Tests\StoreSampleTestCase;

class StoreAcceptanceTest extends StoreSampleTestCase
{
    public function test_stale_cart_edit_cannot_overwrite_another_tab(): void
    {
        $this->login('khach');
        $id = $this->postJson('/api/v1/carts', ['branch_id' => 1])->assertCreated()->json('data.id');
        $path = "/api/v1/carts/$id/items/1";
        $this->putJson($path, ['quantity' => 1, 'version' => 1])->assertOk();
        $this->putJson($path, ['quantity' => 2, 'version' => 1])->assertConflict();
    }

    public function test_unlisted_sku_cannot_be_checked_out_from_saved_cart(): void
    {
        $this->login('khach');
        $id = $this->postJson('/api/v1/carts', ['branch_id' => 1])->assertCreated()->json('data.id');
        $this->putJson("/api/v1/carts/$id/items/1", ['quantity' => 1])->assertOk();
        DB::table('branch_products')->where(['branch_id' => 1, 'variant_id' => 1])->update(['is_active' => false]);
        $this->getJson('/api/v1/branches/1/skus')->assertOk()->assertJsonMissing(['sku' => 'FM-001']);
        $response = $this->postJson('/api/v1/orders', [
            'cart_id' => $id, 'fulfillment_type' => 'pickup', 'payment_method' => 'cod',
        ]);
        $this->assertContains($response->status(), [409, 422]);
        $this->assertDatabaseCount('orders', 2);
    }

    public function test_delivery_requires_proof_before_completion(): void
    {
        $this->login('admin');
        $id = DB::table('orders')->where('fulfillment_type', 'delivery')->sole()->id;
        $path = "/api/v1/admin/orders/$id/status";
        $this->postJson($path, ['status' => 'confirmed'])->assertOk();
        $this->assertDatabaseHas('deliveries', ['order_id' => $id, 'status' => 'pending']);
        $response = $this->postJson($path, ['status' => 'completed']);
        $this->assertContains($response->status(), [409, 422]);
        $this->assertDatabaseMissing('orders', ['id' => $id, 'status' => 'completed']);
    }

    public function test_hidden_parent_does_not_expose_reply_in_public_feed(): void
    {
        $this->login('khach');
        $path = '/api/v1/posts/1/comments';
        $id = $this->postJson($path, ['content' => 'Parent'])->assertCreated()->json('data.id');
        $this->login('admin');
        $this->patchJson("/api/v1/cms/comments/$id/moderate", ['status' => 'approved'])->assertOk();
        $reply = $this->postJson($path, ['content' => 'Child text', 'parent_id' => $id])->assertCreated()->json('data.id');
        $this->patchJson("/api/v1/cms/comments/$reply/moderate", ['status' => 'approved'])->assertOk();
        $this->patchJson("/api/v1/cms/comments/$id/moderate", ['status' => 'hidden'])->assertOk();
        $slug = DB::table('posts')->where('id', 1)->value('slug');
        $this->getJson('/api/v1/posts/'.$slug)->assertOk()->assertJsonMissing(['content' => 'Child text']);
        $this->getJson('/api/v1/posts')->assertOk()->assertJsonMissing(['content' => 'Child text']);
    }
}
