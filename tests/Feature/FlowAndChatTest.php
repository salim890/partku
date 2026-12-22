<?php

namespace Tests\Feature;

use App\Models\ChatMessage;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FlowAndChatTest extends TestCase
{
    use RefreshDatabase;

    public function test_cart_stock_validation_prevents_adding_more_than_available_stock()
    {
        $product = Product::create([
            'name' => 'Busi Honda Beat',
            'slug' => 'busi-honda-beat',
            'part_number' => '31916-KRM-841',
            'category' => 'Pengapian',
            'price' => 50000,
            'stock' => 2,
        ]);

        // Attempt to add 5 items (stock is only 2)
        $response = $this->post(route('cart.add', $product->id), [
            'qty' => 5,
        ]);

        $response->assertSessionHas('error');
        $this->assertEmpty(session('cart'));

        // Add 2 items (valid)
        $validResponse = $this->post(route('cart.add', $product->id), [
            'qty' => 2,
        ]);

        $validResponse->assertSessionHas('success');
        $this->assertEquals(2, session('cart')[(string)$product->id]['qty']);

        // Attempt to update cart quantity to 10 via PUT
        $updateResponse = $this->withSession([
            'cart' => [
                (string)$product->id => [
                    'product_id' => $product->id,
                    'variant_id' => null,
                    'qty' => 2,
                    'price' => 50000,
                ],
            ],
        ])->put(route('cart.update', $product->id), [
            'qty' => 10,
        ]);

        $updateResponse->assertSessionHas('error');
    }

    public function test_customer_can_upload_payment_proof_for_own_order()
    {
        Storage::fake('public');

        $customer = User::factory()->create([
            'role' => 'customer',
        ]);

        $order = Order::create([
            'user_id' => $customer->id,
            'order_number' => 'ORD-12345',
            'customer_name' => 'Budi',
            'customer_email' => 'budi@test.com',
            'customer_phone' => '08123456789',
            'customer_address' => 'Jl. Merdeka No 1',
            'payment_method' => 'bank_transfer',
            'total_amount' => 100000,
            'status' => 'pending',
        ]);

        $file = UploadedFile::fake()->create('bukti_transfer.jpg', 100, 'image/jpeg');

        $response = $this->actingAs($customer)
            ->post(route('order.upload.proof', $order->id), [
                'payment_proof' => $file,
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $order->refresh();
        $this->assertNotNull($order->payment_proof);
        $this->assertNotNull($order->payment_proof_data);
        $this->assertStringStartsWith('data:image/', $order->payment_proof_data);

        $uploadedPath = public_path($order->payment_proof);
        $this->assertFileExists($uploadedPath);
        @unlink($uploadedPath);
    }

    public function test_customer_cannot_upload_payment_proof_to_other_customer_order()
    {
        Storage::fake('public');

        $customer1 = User::factory()->create(['role' => 'customer']);
        $customer2 = User::factory()->create(['role' => 'customer']);

        $order = Order::create([
            'user_id' => $customer1->id,
            'order_number' => 'ORD-12346',
            'customer_name' => 'Budi',
            'customer_email' => 'budi@test.com',
            'customer_phone' => '08123456789',
            'customer_address' => 'Jl. Merdeka No 1',
            'payment_method' => 'bank_transfer',
            'total_amount' => 100000,
            'status' => 'pending',
        ]);

        $file = UploadedFile::fake()->create('bukti_transfer.jpg', 100, 'image/jpeg');

        $response = $this->actingAs($customer2)
            ->post(route('order.upload.proof', $order->id), [
                'payment_proof' => $file,
            ]);

        $response->assertStatus(403);
    }

    public function test_customer_and_admin_live_support_chat_flow()
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'name' => 'Admin PartKu',
        ]);

        $customer = User::factory()->create([
            'role' => 'customer',
            'name' => 'Budi Customer',
        ]);

        // 1. Customer sends message
        $customerSendResponse = $this->actingAs($customer)
            ->postJson(route('chat.send'), [
                'message' => 'Halo mimin, kampas rem Vario ready?',
            ]);

        $customerSendResponse->assertStatus(200)
            ->assertJson(['status' => 'success']);

        $this->assertDatabaseHas('chat_messages', [
            'sender_id' => $customer->id,
            'receiver_id' => $admin->id,
            'message' => 'Halo mimin, kampas rem Vario ready?',
        ]);

        // 2. Customer fetches own messages
        $customerGet = $this->actingAs($customer)
            ->getJson(route('chat.messages'));

        $customerGet->assertStatus(200);
        $this->assertCount(1, $customerGet->json('messages'));
        $this->assertEquals('Halo mimin, kampas rem Vario ready?', $customerGet->json('messages')[0]['message']);

        // 3. Admin views conversations list
        $adminConvResponse = $this->actingAs($admin)
            ->getJson(route('admin.chat.conversations'));

        $adminConvResponse->assertStatus(200);
        $conversations = $adminConvResponse->json('conversations');
        $this->assertNotEmpty($conversations);
        $this->assertEquals($customer->id, $conversations[0]['id']);

        // 4. Admin replies to customer
        $adminReplyResponse = $this->actingAs($admin)
            ->postJson(route('admin.chat.send'), [
                'customer_id' => $customer->id,
                'message' => 'Halo kak Budi, ready stok banyak! Silakan diorder ya.',
            ]);

        $adminReplyResponse->assertStatus(200)
            ->assertJson(['status' => 'success']);

        // 5. Customer polls new message using after_id
        $firstMsgId = $customerGet->json('messages')[0]['id'];
        $customerPollResponse = $this->actingAs($customer)
            ->getJson(route('chat.messages', ['after_id' => $firstMsgId]));

        $customerPollResponse->assertStatus(200);
        $this->assertCount(1, $customerPollResponse->json('messages'));
        $this->assertEquals('Halo kak Budi, ready stok banyak! Silakan diorder ya.', $customerPollResponse->json('messages')[0]['message']);
    }

    public function test_non_admin_cannot_access_admin_chat()
    {
        $customer = User::factory()->create(['role' => 'customer']);

        $response = $this->actingAs($customer)
            ->get(route('admin.chat.index'));

        $response->assertRedirect(route('home'))->assertSessionHas('error');

        $this->actingAs($customer)
            ->getJson(route('admin.chat.index'))
            ->assertStatus(403);
    }

    public function test_customer_can_login_and_is_redirected_to_home()
    {
        $customer = User::factory()->create([
            'email' => 'customer@partku.com',
            'role' => 'customer',
            'password' => bcrypt('password'),
        ]);

        $response = $this->post(route('login'), [
            'email' => 'customer@partku.com',
            'password' => 'password',
        ]);

        $response->assertRedirect(route('home'));
        $response->assertSessionHas('success');
        $this->assertAuthenticatedAs($customer);
    }

    public function test_consultation_form_sends_message_directly_to_admin_chat()
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'name' => 'Admin PartKu',
        ]);

        $customer = User::factory()->create([
            'role' => 'customer',
            'name' => 'Budi Customer',
        ]);

        $response = $this->actingAs($customer)
            ->post(route('konsultasi.send'), [
                'motor' => 'Beat Fi',
                'tahun' => 2021,
                'complaint' => 'CVT bergetar saat tarikan awal gas pelan.',
            ]);

        $response->assertRedirect(route('konsultasi'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('chat_messages', [
            'sender_id' => $customer->id,
            'receiver_id' => $admin->id,
        ]);

        $latestMsg = ChatMessage::where('sender_id', $customer->id)->latest()->first();
        $this->assertStringContainsString('KONSULTASI & DIAGNOSA MOTOR', $latestMsg->message);
        $this->assertStringContainsString('CVT bergetar saat tarikan awal gas pelan', $latestMsg->message);
    }
}
