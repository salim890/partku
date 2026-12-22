<?php

use App\Mail\OtpMail;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Review;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

function makeProduct(array $overrides = []): Product
{
    static $seq = 1;
    $id = $seq++;

    return Product::create(array_merge([
        'name'        => "Kampas Rem Honda #{$id}",
        'slug'        => "kampas-rem-honda-{$id}",
        'part_number' => "06455-KVB-{$id}00",
        'category'    => 'Pengereman',
        'motor_models'=> 'Vario, Beat',
        'price'       => 50000,
        'stock'       => 10,
        'stock_in'    => 10,
        'is_popular'  => false,
    ], $overrides));
}

function makeOrderForUser(User $user, Product $product, string $status = 'pending', int $qty = 1): Order
{
    $order = Order::create([
        'user_id'          => $user->id,
        'order_number'     => 'PK-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3))),
        'access_token'     => bin2hex(random_bytes(32)),
        'customer_name'    => $user->name,
        'customer_email'   => $user->email,
        'customer_phone'   => '081234567890',
        'customer_address' => 'Jl. Merdeka No. 123, Pekalongan',
        'payment_method'   => 'QRIS',
        'shipping_method'  => 'JNE Reguler',
        'courier_name'     => 'JNE Reguler',
        'shipping_cost'    => 15000,
        'total_amount'     => ($product->price * $qty) + 15000,
        'status'           => $status,
    ]);

    OrderItem::create([
        'order_id'              => $order->id,
        'product_id'            => $product->id,
        'qty'                   => $qty,
        'price'                 => $product->price,
        'product_name_snapshot' => $product->name,
        'price_snapshot'        => $product->price,
    ]);

    return $order;
}

test('registration stores hashed OTP and rejects weak passwords', function () {
    Mail::fake();

    $weak = $this->post('/register', [
        'name'                  => 'Budi Santoso',
        'email'                 => 'budi@example.com',
        'password'              => '12345',
        'password_confirmation' => '12345',
        'terms'                 => '1',
    ]);
    $weak->assertSessionHasErrors('password');

    $ok = $this->post('/register', [
        'name'                  => 'Budi Santoso',
        'email'                 => 'budi@example.com',
        'password'              => 'Password123!',
        'password_confirmation' => 'Password123!',
        'terms'                 => '1',
    ]);
    $ok->assertRedirect(route('verify.otp.form'));

    $sentOtp = null;
    Mail::assertSent(OtpMail::class, function (OtpMail $mail) use (&$sentOtp) {
        if ($mail->hasTo('budi@example.com')) {
            $sentOtp = $mail->otp;
            return true;
        }
        return false;
    });

    $user = User::where('email', 'budi@example.com')->first();
    expect($user)->not->toBeNull();
    expect($user->otp_code)->not->toMatch('/^\d{6}$/'); // must be hashed, not plain 6 digits
    expect($sentOtp)->toBeNumeric();
    expect(session('otp_hint'))->toBeNull(); // no session leak when mailer succeeds
    expect(Hash::check((string) $sentOtp, $user->otp_code))->toBeTrue();
});

test('OTP verification rejects wrong, expired, and brute-forced codes', function () {
    $user = User::create([
        'name'             => 'Siti Aminah',
        'email'            => 'siti@example.com',
        'password'         => Hash::make('Password123!'),
        'role'             => 'customer',
        'otp_code'         => Hash::make('654321'),
        'otp_expires_at'   => now()->addMinutes(10),
        'otp_attempts'     => 0,
        'otp_last_sent_at' => now(),
    ]);

    // Wrong OTP increments attempts
    $this->withSession(['verify_email' => $user->email])
        ->post(route('verify.otp.submit'), ['otp_code' => '111111'])
        ->assertSessionHasErrors('otp_code');

    expect($user->fresh()->otp_attempts)->toBe(1);

    // Resend cooldown enforced within 60 seconds
    $this->withSession(['verify_email' => $user->email])
        ->post(route('verify.otp.resend'))
        ->assertSessionHasErrors('otp_code');

    // Expired OTP rejected
    $user->update(['otp_expires_at' => now()->subMinute()]);
    $this->withSession(['verify_email' => $user->email])
        ->post(route('verify.otp.submit'), ['otp_code' => '654321'])
        ->assertSessionHasErrors('otp_code');

    // Valid unexpired OTP succeeds
    $user->update([
        'otp_code'       => Hash::make('654321'),
        'otp_expires_at' => now()->addMinutes(10),
        'otp_attempts'   => 0,
    ]);
    $this->withSession(['verify_email' => $user->email])
        ->post(route('verify.otp.submit'), ['otp_code' => '654321'])
        ->assertRedirect('/');

    expect($user->fresh()->email_verified_at)->not->toBeNull();
});

test('admin routes strictly isolate customer and guest access', function () {
    $customer = User::factory()->create(['role' => 'customer']);
    $admin = User::factory()->create(['role' => 'admin']);

    $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
    $this->actingAs($customer)->get(route('admin.dashboard'))->assertRedirect(route('home'));
    $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
});

test('cart validates max stock and cleanly separates product_id and variant_id', function () {
    $product = makeProduct(['stock' => 5]);
    $variant = ProductVariant::create([
        'product_id' => $product->id,
        'name'       => 'Depan CBS',
        'price'      => 75000,
        'stock'      => 2,
    ]);

    // Exceeding variant stock fails
    $this->postJson(route('cart.add', $product->id), [
        'variant_id' => $variant->id,
        'qty'        => 3,
    ])->assertStatus(422);

    // Valid add stores product_id and variant_id separately without price
    $this->postJson(route('cart.add', $product->id), [
        'variant_id' => $variant->id,
        'qty'        => 2,
    ])->assertOk();

    $cart = session('cart');
    $key = $product->id . '_' . $variant->id;
    expect($cart)->toHaveKey($key);
    expect($cart[$key]['product_id'])->toBe($product->id);
    expect($cart[$key]['variant_id'])->toBe($variant->id);
    expect($cart[$key]['qty'])->toBe(2);
    expect($cart[$key])->not->toHaveKey('price');
});

test('checkout calculates authoritative server shipping and ignores client tampering', function () {
    $product = makeProduct(['price' => 100000, 'stock' => 5]);

    $this->withSession([
        'cart' => [
            (string) $product->id => [
                'product_id' => $product->id,
                'variant_id' => null,
                'qty'        => 1,
                'price'      => 1, // tampered session price must be ignored
            ],
        ],
    ])->post(route('checkout.process'), [
        'name'            => 'Andi Tester',
        'email'           => 'andi@example.com',
        'phone'           => '081234567890',
        'address'         => 'Jl. Pahlawan No. 10, Pekalongan',
        'shipping_method' => 'JNE Reguler|0', // tampered cost "|0" must be ignored
        'shipping_cost'   => 0,               // hidden field tampering ignored
        'payment'         => 'QRIS',
        'terms'           => '1',
    ])->assertRedirect();

    $order = Order::latest('id')->first();
    expect($order)->not->toBeNull();
    expect($order->shipping_method)->toBe('JNE Reguler');
    expect((int) $order->shipping_cost)->toBe(15000);
    expect((int) $order->total_amount)->toBe(115000); // 100000 DB price + 15000 server shipping
    expect($order->access_token)->toHaveLength(64);
    expect($product->fresh()->stock)->toBe(4);
});

test('checkout prevents overselling last stock and restores stock on cancel', function () {
    $product = makeProduct(['price' => 50000, 'stock' => 1]);
    $service = app(OrderService::class);

    $payload = [
        'name'            => 'Pembeli Satu',
        'email'           => 'satu@example.com',
        'phone'           => '081234567890',
        'address'         => 'Jl. Veteran No. 5, Pekalongan',
        'shipping_method' => 'Ambil di Tempat',
        'payment'         => 'QRIS',
    ];
    $cart = [
        (string) $product->id => [
            'product_id' => $product->id,
            'variant_id' => null,
            'qty'        => 1,
        ],
    ];

    $order1 = $service->processCheckout($payload, $cart);
    expect($product->fresh()->stock)->toBe(0);

    // Second buyer cannot purchase last unit (already 0)
    expect(fn () => $service->processCheckout($payload, $cart))->toThrow(\Exception::class);
    expect($product->fresh()->stock)->toBe(0);

    // Cancelling restores stock automatically
    OrderService::restoreStock($order1);
    $order1->update(['status' => 'cancelled']);
    expect($product->fresh()->stock)->toBe(1);
});

test('webhook enforces HMAC signature, fail-closed config, and idempotency', function () {
    $user = User::factory()->create(['role' => 'customer']);
    $product = makeProduct(['stock' => 5]);
    $order = makeOrderForUser($user, $product, 'pending');

    $body = json_encode([
        'event_id'     => 'evt_unique_001',
        'order_number' => $order->order_number,
        'status'       => 'paid',
    ]);

    // Missing secret fails closed (503)
    config(['services.webhook.secret' => null]);
    $this->call('POST', '/api/webhook/payment', [], [], [], ['CONTENT_TYPE' => 'application/json'], $body)
        ->assertStatus(503);

    // Configure secret
    config(['services.webhook.secret' => 'test_secret_xyz_999']);

    // Invalid signature rejected (401)
    $this->call('POST', '/api/webhook/payment', [], [], [], [
        'CONTENT_TYPE'      => 'application/json',
        'HTTP_X_SIGNATURE'  => 'invalid_signature',
    ], $body)->assertStatus(401);

    // Valid signature succeeds (200)
    $sig = hash_hmac('sha256', $body, 'test_secret_xyz_999');
    $this->call('POST', '/api/webhook/payment', [], [], [], [
        'CONTENT_TYPE'      => 'application/json',
        'HTTP_X_SIGNATURE'  => $sig,
    ], $body)->assertOk();

    expect($order->fresh()->status)->toBe('paid');

    // Duplicate event_id is idempotently ignored
    $this->call('POST', '/api/webhook/payment', [], [], [], [
        'CONTENT_TYPE'      => 'application/json',
        'HTTP_X_SIGNATURE'  => $sig,
    ], $body)->assertOk()->assertJson(['message' => 'Duplicate Event, Ignored']);

    // Logistics webhook also enforces HMAC signature
    $logBody = json_encode([
        'event_id'        => 'evt_log_001',
        'order_number'    => $order->order_number,
        'tracking_number' => 'JNE123456789',
        'courier_name'    => 'JNE Reguler',
    ]);
    $this->call('POST', '/api/webhook/logistics', [], [], [], [
        'CONTENT_TYPE'     => 'application/json',
        'HTTP_X_SIGNATURE' => 'wrong',
    ], $logBody)->assertStatus(401);

    $logSig = hash_hmac('sha256', $logBody, 'test_secret_xyz_999');
    $this->call('POST', '/api/webhook/logistics', [], [], [], [
        'CONTENT_TYPE'     => 'application/json',
        'HTTP_X_SIGNATURE' => $logSig,
    ], $logBody)->assertOk();

    expect($order->fresh()->status)->toBe('shipped');
    expect($order->fresh()->tracking_number)->toBe('JNE123456789');
});

test('invoice access blocks IDOR and allows owner, admin, or valid access_token', function () {
    $owner = User::factory()->create(['role' => 'customer']);
    $other = User::factory()->create(['role' => 'customer']);
    $admin = User::factory()->create(['role' => 'admin']);
    $product = makeProduct();
    $order = makeOrderForUser($owner, $product, 'paid');

    // Guest without token denied
    $this->get(route('order.success', $order->id))->assertStatus(403);

    // Other customer denied
    $this->actingAs($other)->get(route('order.success', $order->id))->assertStatus(403);

    // Owner allowed
    $this->actingAs($owner)->get(route('order.success', $order->id))->assertOk();

    // Admin allowed
    $this->actingAs($admin)->get(route('order.success', $order->id))->assertOk();

    // Guest with valid signed access_token allowed
    auth()->logout();
    $this->get(route('order.success', ['id' => $order->id, 'token' => $order->access_token]))->assertOk();
});

test('reviews enforce verified purchase only and prevent duplicates', function () {
    $user = User::factory()->create(['role' => 'customer']);
    $purchased = makeProduct();
    $otherProduct = makeProduct();

    $pendingOrder = makeOrderForUser($user, $purchased, 'pending');
    $completedOrder = makeOrderForUser($user, $purchased, 'completed');

    // Non-completed order rejected
    $this->actingAs($user)
        ->post(route('review.store', [$pendingOrder->id, $purchased->id]), ['rating' => 5])
        ->assertSessionHas('error');

    // Product not in order rejected (403)
    $this->actingAs($user)
        ->post(route('review.store', [$completedOrder->id, $otherProduct->id]), ['rating' => 5])
        ->assertStatus(403);

    // Valid completed order item accepted
    $this->actingAs($user)
        ->post(route('review.store', [$completedOrder->id, $purchased->id]), ['rating' => 5, 'comment' => 'Original mantap!'])
        ->assertSessionHas('success');

    expect(Review::count())->toBe(1);

    // Duplicate review rejected
    $this->actingAs($user)
        ->post(route('review.store', [$completedOrder->id, $purchased->id]), ['rating' => 4])
        ->assertSessionHas('error');

    expect(Review::count())->toBe(1);
});

test('health check and dynamic sitemap return valid responses', function () {
    makeProduct(['slug' => 'v-belt-vario-150-test']);

    $this->get('/health')
        ->assertOk()
        ->assertJson([
            'status'   => 'ok',
            'database' => 'connected',
        ]);

    $this->get('/sitemap.xml')
        ->assertOk()
        ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
        ->assertSee('v-belt-vario-150-test', false);
});

test('GET logout fallback redirects safely without 419 or 405', function () {
    $this->get('/logout')->assertRedirect(route('home'));

    $customer = User::factory()->create(['role' => 'customer']);
    $this->actingAs($customer)
        ->get('/logout')
        ->assertRedirect(route('home'));
    $this->assertAuthenticatedAs($customer);
});

test('login and register pages use minimal official layout without navbar, chat widget, or demo accounts', function () {
    foreach (['/login', '/register'] as $url) {
        $this->get($url)
            ->assertOk()
            ->assertSee('PartKu')
            ->assertDontSee('Akun Uji Coba')
            ->assertDontSee('customer@partku.com')
            ->assertDontSee('admin@partku.com')
            ->assertDontSee('id="partkuChatWidget"', false)
            ->assertDontSee('id="partkuNavSearch"', false);
    }
});
