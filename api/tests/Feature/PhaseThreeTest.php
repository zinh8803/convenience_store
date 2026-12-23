<?php

namespace Tests\Feature;

use App\Models\Delivery;
use App\Models\Notification;
use App\Models\User;
use Database\Seeders\BranchStaffSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\StoreSampleTestCase;

class PhaseThreeTest extends StoreSampleTestCase
{
    private function mobile($name = 'khach')
    {
        $password = Str::random(24);
        $email = "$name@freshmart.test";
        User::where('email', $email)->firstOrFail()->update(['password_hash' => $password]);
        $s = $this->postJson('/api/v1/auth/customer/login', compact('email', 'password'))->assertOk()->json('data');
        $this->withToken($s['access_token']);

        return $s;
    }

    private function basket($branch)
    {
        $cart = $this->postJson('/api/v1/carts', ['branch_id' => $branch])->assertCreated()->json('data');
        $cart = $this->putJson('/api/v1/carts/'.$cart['id'].'/items/1', ['version' => $cart['version'], 'quantity' => 1])->assertOk()->json('data');
        $options = ['version' => $cart['version'], 'fulfillment_type' => 'pickup'];
        $q = $this->postJson('/api/v1/carts/'.$cart['id'].'/quote', $options)->assertOk()->json('data');

        return [$cart, $options + ['cart_id' => $cart['id'], 'payment_method' => 'cod', 'expected_total_vnd' => $q['grand_total_vnd'], 'quote_token' => $q['quote_token']]];
    }

    public function test_order_channel_is_derived_from_session(): void
    {
        $this->mobile();
        [, $body] = $this->basket(1);
        $this->login('khach');
        unset($body['quote_token']);
        $this->postJson('/api/v1/orders', ['channel' => 'customer_app'] + $body)
            ->assertCreated()->assertJsonPath('data.channel', 'web');
    }

    public function test_quote_uses_delivery_as_default_like_checkout(): void
    {
        $this->mobile();
        [$cart, $body] = $this->basket(1);
        $address = $this->getJson('/api/v1/me/addresses')->assertOk()->json('data.0.id');
        $options = ['version' => $cart['version'], 'address_id' => $address];
        $quote = $this->postJson('/api/v1/carts/'.$cart['id'].'/quote', $options)->assertOk()->json('data');
        $this->withHeader('Idempotency-Key', Str::uuid()->toString())->postJson('/api/v1/orders', [
            'fulfillment_type' => 'delivery', 'expected_total_vnd' => $quote['grand_total_vnd'],
            'quote_token' => $quote['quote_token'],
        ] + $options + $body)->assertCreated();
    }

    public function test_three_branches_quote_expiration_replay_and_web_change(): void
    {
        $s = $this->mobile();
        foreach ([1, 2, 3] as $branch) {
            [$cart,$body] = $this->basket($branch);
            $this->withHeader('Idempotency-Key', Str::uuid()->toString());
            $this->postJson('/api/v1/orders', ['points' => 1] + $body)->assertConflict();
            $o = $this->postJson('/api/v1/orders', $body)->assertCreated()->assertJsonPath('data.channel', 'customer_app')->assertJsonPath('data.branch_id', (string) $branch)->json('data');
            $this->travel(6)->minutes();
            $this->postJson('/api/v1/orders', $body)->assertCreated()->assertJsonPath('data.id', $o['id']);
            $this->travelBack();
            $this->getJson('/api/v1/orders/lookup')->assertOk()->assertJsonPath('data.id', $o['id']);
            $this->postJson('/api/v1/orders/'.$o['id'].'/cancel')->assertOk();
        }
        [$cart,$body] = $this->basket(1);
        $this->withHeader('Idempotency-Key', Str::uuid()->toString());
        $this->travel(6)->minutes();
        $this->postJson('/api/v1/orders', $body)->assertConflict();
        $this->travelBack();
        $this->login('khach');
        $this->putJson('/api/v1/carts/'.$cart['id'].'/items/1', ['quantity' => 2])->assertOk();
        $this->withToken($s['access_token'])->postJson('/api/v1/orders', $body)->assertConflict();
        $this->assertDatabaseCount('orders', 5);
    }

    public function test_mobile_identity_cannot_access_admin_or_another_customer(): void
    {
        $s = $this->mobile('admin');
        $this->getJson('/api/v1/admin/orders')->assertForbidden();
        $this->getJson('/api/v1/me')->assertJsonPath('data.permissions', []);
        $this->postJson('/api/v1/auth/mobile/refresh', ['refresh_token' => $s['refresh_token']])->assertUnauthorized();
        $this->postJson('/api/v1/auth/customer/refresh', ['refresh_token' => $s['refresh_token']])->assertOk();
        $this->postJson('/api/v1/auth/customer/refresh', ['refresh_token' => $s['refresh_token']])->assertUnauthorized();
        $this->getJson('/api/v1/me')->assertUnauthorized();
        $new = $this->postJson('/api/v1/auth/customer/register', ['name' => 'QA', 'email' => 'new@freshmart.test', 'password' => Str::random(24)])->assertCreated()->json('data');
        $this->withToken($new['access_token'])->getJson('/api/v1/orders/1')->assertForbidden();
        $this->getJson('/api/v1/me/orders')->assertJsonCount(0, 'data');
    }

    public function test_notification_scope_push_and_remote_logout(): void
    {
        $s = $this->mobile();
        $u = $s['user_id'];
        $this->getJson('/api/v1/me')->assertOk();
        foreach (['order', 'marketing'] as $type) {
            $n = Notification::create(['user_id' => $u, 'type' => $type, 'title' => 'QA-'.$type, 'data' => ['order_id' => 1]]);
        }
        $this->getJson('/api/v1/me/notifications')->assertJsonMissing(['title' => 'QA-marketing'])->assertJsonFragment(['title' => 'QA-order']);
        $this->patchJson('/api/v1/me/preferences', ['marketing' => true, 'transactions' => false])->assertOk();
        $this->getJson('/api/v1/me/notifications')->assertJsonMissing(['title' => 'QA-order'])->assertJsonFragment(['title' => 'QA-marketing']);
        $this->putJson('/api/v1/me/device', ['platform' => 'ios', 'token' => Str::random(32)])->assertOk();
        $this->login('khach');
        $this->deleteJson('/api/v1/auth/sessions/'.$s['session']['id'])->assertNoContent();
        $this->assertNotNull(DB::table('push_devices')->value('disabled_at'));
        $this->withToken($s['access_token'])->getJson('/api/v1/me')->assertUnauthorized();
        $this->mobile('admin');
        $this->postJson('/api/v1/me/notifications/'.$n->id.'/read')->assertNotFound();
        $this->getJson('/api/v1/me/notifications')->assertJsonMissing(['title' => 'QA-order']);
    }

    public function test_customer_app_to_shipper_delivery_and_aftercare(): void
    {
        $this->seed(BranchStaffSeeder::class);
        $user = $this->mobile();
        $address = $this->postJson('/api/v1/me/addresses', ['recipient_name' => 'An', 'phone' => '0900000011', 'address_line' => '1 Nguyễn Huệ', 'administrative_area' => 'Quận 1'])->assertCreated()->json('data.id');
        [$cart] = $this->basket(1);
        $this->putJson('/api/v1/carts/'.$cart['id'].'/items/1', ['quantity' => 2])->assertUnprocessable();
        $options = ['fulfillment_type' => 'delivery', 'address_id' => $address, 'version' => $cart['version'], 'coupon_code' => 'FRESH10'];
        $quote = $this->postJson('/api/v1/carts/'.$cart['id'].'/quote', $options)->assertOk()->json('data');
        $payload = $options + ['payment_method' => 'cod', 'cart_id' => $cart['id'], 'expected_total_vnd' => $quote['grand_total_vnd'], 'quote_token' => $quote['quote_token']];
        $this->postJson('/api/v1/orders', $payload)->assertUnprocessable();
        $order = $this->postJson('/api/v1/orders', $payload, ['Idempotency-Key' => Str::random(24)])->assertCreated()->json('data');
        $id = $order['id'];
        $d = Delivery::where('order_id', $id)->firstOrFail();
        $url = '/api/v1/deliveries/'.$d->id;
        $this->login('quanly.fm01');
        foreach (['confirmed', 'preparing'] as $status) {
            $this->postJson("/api/v1/admin/orders/$id/status", compact('status'))->assertOk();
        }
        $this->postJson("/api/v1/admin/orders/$id/pack")->assertOk();
        $email = 'shipper.fm01@freshmart.test';
        $password = Str::random(24);
        User::where('email', $email)->firstOrFail()->update(['password_hash' => $password]);
        $c = $this->postJson('/api/v1/shipper/challenge', compact('email', 'password') + ['branch' => 'FM01'])->assertOk()->json('data');
        $ship = $this->postJson('/api/v1/shipper/login', ['otp' => $c['local_code'], 'challenge' => $c['challenge'], 'device' => 'test'])->assertOk()->json('data.access_token');
        $this->withToken($ship);
        foreach (['start', 'ready'] as $action) {
            $this->postJson('/api/v1/shipper/shift', compact('action'))->assertOk();
        }
        $actionData = fn () => ['key' => Str::random(24), 'version' => $d->fresh()->version];
        $this->postJson($url.'/claim', $actionData())->assertOk();
        $this->login('quanly.fm01');
        $this->postJson('/api/v1/admin/deliveries/'.$d->id.'/handover', $actionData() + ['code' => $order['number'], 'bags' => 1, 'sealed' => true])->assertOk();
        $this->withToken($user['access_token']);
        $this->getJson('/api/v1/me/notifications')->assertJsonFragment(['type' => 'order_delivery']);
        $otp = $this->getJson("/api/v1/orders/$id")->assertOk()->json('data.delivery.delivery_otp');
        $this->withToken($ship)->postJson($url.'/complete', $actionData() + ['delivery_otp' => $otp, 'collected_vnd' => $quote['grand_total_vnd']])->assertOk();
        $this->withToken($user['access_token'])->getJson("/api/v1/orders/$id")->assertJsonPath('data.state', 'completed')->assertJsonPath('data.delivery.delivery_otp', null);
        $this->postJson("/api/v1/orders/$id/support", ['message' => 'Cần hỗ trợ'])->assertCreated();
        $this->postJson('/api/v1/returns',['order_id' => $id, 'reason' => 'QA', 'items' => [['order_item_id' => $order['items'][0]['id'], 'quantity' => 1]]])->assertCreated();
    }
}
