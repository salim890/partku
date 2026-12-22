<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BusinessHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_checkout_computes_authoritative_shipping_cost_and_coupon_server_side()
    {
        $product = Product::create([
            'name'        => 'V-Belt Honda Vario 150',
            'slug'        => 'v-belt-honda-vario-150',
            'part_number' => '23100-K36-J01',
            'category'    => 'CVT',
            'price'       => 100000,
            'stock'       => 10,
        ]);

        // Attempt to tamper shipping_cost to 0 while choosing JNE Reguler (15.000)
        $response = $this->withSession([
            'cart' => [
                (string) $product->id => [
                    'product_id' => $product->id,
                    'variant_id' => null,
                    'qty'        => 2,
                    'price'      => 1, // tampered session price should be ignored
                ],
            ],
        ])->post(route('checkout.process'), [
            'name'            => 'Andi Motor',
            'email'           => 'andi@example.com',
            'phone'           => '081234567890',
            'address'         => 'Jl. Merdeka No. 45, Pekalongan',
            'shipping_method' => 'JNE Reguler|15000',
            'shipping_cost'   => 0, // tampered client field
            'payment'         => 'QRIS',
            'coupon'          => 'PARTKU10',
            'terms'           => 'on',
        ]);

        $order = Order::first();
        $this->assertNotNull($order);
        $response->assertRedirect(route('order.success', ['id' => $order->id, 'token' => $order->access_token]));

        // Subtotal = 2 * 100000 = 200000; 10% coupon = 20000; shipping = 15000 -> total = 195000
        $this->assertEquals(15000, $order->shipping_cost);
        $this->assertEquals(195000, $order->total_amount);

        // Guest creator can view their own order success page in the same session
        $this->get(route('order.success', $order->id))->assertStatus(200);
    }

    public function test_cart_rejects_negative_qty_and_mismatched_variant()
    {
        $productA = Product::create([
            'name'        => 'Oli MPX2',
            'slug'        => 'oli-mpx2',
            'part_number' => '08232-2MB-K0LN1',
            'category'    => 'Mesin',
            'price'       => 55000,
            'stock'       => 10,
        ]);

        $productB = Product::create([
            'name'        => 'Kampas Rem Beat',
            'slug'        => 'kampas-rem-beat',
            'part_number' => '06455-KVB-T01',
            'category'    => 'Pengereman',
            'price'       => 45000,
            'stock'       => 10,
        ]);

        $variantB = ProductVariant::create([
            'product_id' => $productB->id,
            'name'       => 'Depan',
            'price'      => 45000,
            'stock'      => 10,
        ]);

        // Negative qty rejected
        $this->post(route('cart.add', $productA->id), ['qty' => -3])
            ->assertSessionHasErrors('qty');

        // Variant belonging to productB cannot be attached to productA
        $this->post(route('cart.add', $productA->id), [
            'qty'        => 1,
            'variant_id' => $variantB->id,
        ])->assertSessionHas('error');

        $this->assertEmpty(session('cart'));
    }

    public function test_logistics_and_payment_webhooks_require_valid_hmac_signature()
    {
        $order = Order::create([
            'order_number'     => 'PK-TEST-9999',
            'customer_name'    => 'Budi',
            'customer_email'   => 'budi@example.com',
            'customer_phone'   => '081234567890',
            'customer_address' => 'Jl. Sudirman No 10',
            'payment_method'   => 'QRIS',
            'total_amount'     => 100000,
            'status'           => 'paid',
        ]);

        // Unconfigured secret fails closed with 503
        config(['services.webhook.secret' => null]);
        $this->postJson('/api/webhook/logistics', [
            'event_id'        => 'evt-log-test-9999',
            'order_number'    => 'PK-TEST-9999',
            'tracking_number' => 'JNE123456',
        ])->assertStatus(503);

        // Configure secret and verify missing signature fails with 401
        $secret = 'test_webhook_secret_partku';
        config(['services.webhook.secret' => $secret]);

        $this->postJson('/api/webhook/logistics', [
            'event_id'        => 'evt-log-test-9999',
            'order_number'    => 'PK-TEST-9999',
            'tracking_number' => 'JNE123456',
        ])->assertStatus(401);

        // Valid HMAC signature succeeds
        $payload = json_encode([
            'event_id'        => 'evt-log-test-9999',
            'order_number'    => 'PK-TEST-9999',
            'tracking_number' => 'JNE123456',
        ]);
        $sig = hash_hmac('sha256', $payload, $secret);

        $this->call(
            'POST',
            '/api/webhook/logistics',
            [],
            [],
            [],
            [
                'HTTP_X_SIGNATURE' => $sig,
                'CONTENT_TYPE'     => 'application/json',
                'HTTP_ACCEPT'      => 'application/json',
            ],
            $payload
        )->assertStatus(200);

        $order->refresh();
        $this->assertEquals('shipped', $order->status);
        $this->assertEquals('JNE123456', $order->tracking_number);
    }

    public function test_review_cannot_be_submitted_for_product_not_in_order_or_twice()
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $orderedProduct = Product::create([
            'name' => 'Busi Beat', 'slug' => 'busi-beat', 'part_number' => '31916-KRM-841',
            'category' => 'Mesin', 'price' => 25000, 'stock' => 5,
        ]);
        $otherProduct = Product::create([
            'name' => 'Aki Beat', 'slug' => 'aki-beat', 'part_number' => '31500-KWN-901',
            'category' => 'Kelistrikan', 'price' => 220000, 'stock' => 5,
        ]);

        $order = Order::create([
            'user_id'          => $customer->id,
            'order_number'     => 'PK-REV-1001',
            'customer_name'    => $customer->name,
            'customer_email'   => $customer->email,
            'customer_phone'   => '081234567890',
            'customer_address' => 'Jl. Pahlawan No 1',
            'payment_method'   => 'QRIS',
            'total_amount'     => 25000,
            'status'           => 'completed',
        ]);

        OrderItem::create([
            'order_id'   => $order->id,
            'product_id' => $orderedProduct->id,
            'qty'        => 1,
            'price'      => 25000,
        ]);

        // Reviewing unrelated product is forbidden
        $this->actingAs($customer)
            ->post(route('review.store', [$order->id, $otherProduct->id]), ['rating' => 5])
            ->assertStatus(403);

        // First valid review succeeds
        $this->actingAs($customer)
            ->post(route('review.store', [$order->id, $orderedProduct->id]), ['rating' => 5, 'comment' => 'Original mantap'])
            ->assertSessionHas('success');

        // Duplicate review rejected
        $this->actingAs($customer)
            ->post(route('review.store', [$order->id, $orderedProduct->id]), ['rating' => 4])
            ->assertSessionHas('error');
    }

    public function test_business_standard_pages_api_and_404_render_cleanly()
    {
        $this->get(route('home'))->assertStatus(200);
        $this->get(route('katalog'))->assertStatus(200);
        $this->get(route('kebijakan'))->assertStatus(200);
        $this->get(route('syarat'))->assertStatus(200);
        $this->get(route('faq'))->assertStatus(200);
        $this->get(route('kontak'))->assertStatus(200);
        $this->get(route('tentang'))->assertStatus(200);
        $this->get(route('cart.summary'))->assertStatus(200)->assertJson(['status' => 'success']);
        $this->get(route('api.products'))->assertStatus(200)->assertJson(['status' => 'success']);
        $this->get('/halaman-yang-tidak-ada')->assertStatus(404);
    }

    public function test_admin_order_status_enforces_strict_sequential_state_machine()
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $order = Order::create([
            'order_number'     => 'PK-SM-001',
            'customer_name'    => 'Rafi',
            'customer_email'   => 'rafi@example.com',
            'customer_phone'   => '081234567890',
            'customer_address' => 'Jl. Diponegoro No 1',
            'payment_method'   => 'QRIS',
            'total_amount'     => 150000,
            'status'           => 'pending',
        ]);

        // Jumping pending -> shipped is rejected
        $this->actingAs($admin)
            ->put(route('admin.order.status', $order->id), ['status' => 'shipped'])
            ->assertSessionHasErrors('status');
        $this->assertEquals('pending', $order->fresh()->status);

        // Sequential pending -> paid -> packed -> shipped -> completed succeeds
        foreach (['paid', 'packed', 'shipped', 'completed'] as $next) {
            $this->actingAs($admin)
                ->put(route('admin.order.status', $order->id), ['status' => $next])
                ->assertSessionHas('success');
            $this->assertEquals($next, $order->fresh()->status);
        }

        // Completed is final and cannot be changed back or cancelled
        $this->actingAs($admin)
            ->put(route('admin.order.status', $order->id), ['status' => 'cancelled'])
            ->assertSessionHasErrors('status');
        $this->assertEquals('completed', $order->fresh()->status);

        // Cancelled is allowed from pending, paid, or packed, and cancelled is final
        $packedOrder = Order::create([
            'order_number'     => 'PK-SM-002',
            'customer_name'    => 'Sinta',
            'customer_email'   => 'sinta@example.com',
            'customer_phone'   => '081234567891',
            'customer_address' => 'Jl. Ahmad Yani No 2',
            'payment_method'   => 'QRIS',
            'total_amount'     => 90000,
            'status'           => 'packed',
        ]);

        $this->actingAs($admin)
            ->put(route('admin.order.status', $packedOrder->id), ['status' => 'cancelled'])
            ->assertSessionHas('success');
        $this->assertEquals('cancelled', $packedOrder->fresh()->status);

        // Pending order can be cancelled, and cancelled is final
        $pendingOrder = Order::create([
            'order_number'     => 'PK-SM-003',
            'customer_name'    => 'Doni',
            'customer_email'   => 'doni@example.com',
            'customer_phone'   => '081234567892',
            'customer_address' => 'Jl. Veteran No 3',
            'payment_method'   => 'QRIS',
            'total_amount'     => 75000,
            'status'           => 'pending',
        ]);

        $this->actingAs($admin)
            ->put(route('admin.order.status', $pendingOrder->id), ['status' => 'cancelled'])
            ->assertSessionHas('success');
        $this->assertEquals('cancelled', $pendingOrder->fresh()->status);

        $this->actingAs($admin)
            ->put(route('admin.order.status', $pendingOrder->id), ['status' => 'paid'])
            ->assertSessionHasErrors('status');
        $this->assertEquals('cancelled', $pendingOrder->fresh()->status);
    }

    public function test_admin_invoice_and_revenue_report_print_documents_render_cleanly()
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $product = Product::create([
            'name' => 'Kampas Rem Vario', 'slug' => 'kampas-rem-vario', 'part_number' => '06455-K59-A71',
            'category' => 'Pengereman', 'price' => 65000, 'stock' => 10,
        ]);

        $order = Order::create([
            'order_number'     => 'PK-PRT-2026',
            'customer_name'    => 'Hendra',
            'customer_email'   => 'hendra@example.com',
            'customer_phone'   => '081234567893',
            'customer_address' => 'Jl. Sudirman No 88',
            'payment_method'   => 'QRIS',
            'shipping_method'  => 'JNE Reguler',
            'shipping_cost'    => 15000,
            'total_amount'     => 80000,
            'status'           => 'paid',
        ]);

        OrderItem::create([
            'order_id'              => $order->id,
            'product_id'            => $product->id,
            'qty'                   => 1,
            'price'                 => 65000,
            'product_name_snapshot' => $product->name,
            'price_snapshot'        => 65000,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.order.invoice', $order->id))
            ->assertStatus(200)
            ->assertSee('INVOICE RESMI')
            ->assertSee('PK-PRT-2026')
            ->assertSee('06455-K59-A71');

        $this->actingAs($admin)
            ->get(route('admin.reports.revenue'))
            ->assertStatus(200)
            ->assertSee('LAPORAN REKAPITULASI PENDAPATAN & PENJUALAN')
            ->assertSee('TOTAL AKHIR PERIODE')
            ->assertSee('PK-PRT-2026');
    }
}
