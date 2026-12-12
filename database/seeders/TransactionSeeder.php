<?php

namespace Database\Seeders;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class TransactionSeeder extends Seeder
{
    public function run(): void
    {
        // Jangan seed jika sudah ada data order
        if (Order::count() > 0) {
            return;
        }

        $customer = User::where('email', 'customer@partku.com')->first();
        $products = Product::all();

        if ($products->isEmpty()) {
            return;
        }

        $mesinProducts       = $products->where('category', 'Mesin')->values();
        $cvtProducts         = $products->where('category', 'CVT')->values();
        $pengeremanProducts  = $products->where('category', 'Pengereman')->values();
        $kelistrikanProducts = $products->where('category', 'Kelistrikan')->values();

        $sampleCustomers = [
            ['name' => 'Budi Santoso',  'phone' => '081234567891', 'email' => 'budi@gmail.com',    'address' => 'Jl. Sudirman No. 45, Jakarta Selatan'],
            ['name' => 'Agus Pratama',  'phone' => '082198765432', 'email' => 'agus.p@gmail.com',  'address' => 'Jl. Dago No. 12, Bandung'],
            ['name' => 'Siti Rahma',    'phone' => '085712349876', 'email' => 'siti.r@yahoo.com',  'address' => 'Jl. Malioboro No. 88, Yogyakarta'],
            ['name' => 'Rizky Fauzi',   'phone' => '087812904321', 'email' => 'rizky.f@gmail.com',  'address' => 'Jl. Pemuda No. 102, Semarang'],
            ['name' => 'Hendra Wijaya', 'phone' => '089678123456', 'email' => 'hendra.w@gmail.com', 'address' => 'Jl. Basuki Rahmat No. 15, Surabaya'],
            ['name' => 'Dian Permata',  'phone' => '081398213456', 'email' => 'dian.p@gmail.com',   'address' => 'Jl. Gajah Mada No. 67, Denpasar'],
            ['name' => 'Dimas Saputra', 'phone' => '085234567810', 'email' => 'dimas.s@gmail.com',  'address' => 'Jl. Ahmad Yani No. 23, Medan'],
            ['name' => 'Eko Wahyudi',   'phone' => '082212345678', 'email' => 'eko.w@gmail.com',    'address' => 'Jl. Pahlawan No. 5, Malang'],
        ];

        $paymentMethods = ['Transfer Bank BSI', 'Transfer Bank Seabank', 'QRIS', 'E-Wallet', 'COD (Bayar di Tempat)'];
        $shippingMethods = [
            ['method' => 'JNE Reguler', 'cost' => 15000],
            ['method' => 'J&T Express', 'cost' => 18000],
            ['method' => 'SiCepat REG', 'cost' => 16000],
            ['method' => 'Ambil di Tempat', 'cost' => 0],
        ];

        $statuses = ['completed', 'completed', 'shipped', 'paid', 'packed', 'pending'];

        // Buat 18 transaksi realistis dari Mei s/d November 2026
        $counter = 1001;
        for ($monthOffset = 6; $monthOffset >= 0; $monthOffset--) {
            $monthDate = Carbon::now()->subMonths($monthOffset);
            
            // Buat 2-3 transaksi per bulan
            $txThisMonth = ($monthOffset === 0) ? 3 : rand(2, 3);

            for ($t = 0; $t < $txThisMonth; $t++) {
                $day = rand(2, 26);
                $createdAt = $monthDate->copy()->setDay($day)->setHour(rand(8, 20))->setMinute(rand(5, 55));
                
                $cust = $sampleCustomers[array_rand($sampleCustomers)];
                $ship = $shippingMethods[array_rand($shippingMethods)];
                $status = ($monthOffset > 1) ? 'completed' : $statuses[array_rand($statuses)];

                $orderNumber = 'PK-' . $createdAt->format('Ymd') . '-' . $counter++;

                $order = Order::create([
                    'order_number'    => $orderNumber,
                    'user_id'         => ($customer && rand(0, 1) === 1) ? $customer->id : null,
                    'customer_name'   => $cust['name'],
                    'customer_email'  => $cust['email'],
                    'customer_phone'  => $cust['phone'],
                    'customer_address'=> $cust['address'],
                    'payment_method'  => $paymentMethods[array_rand($paymentMethods)],
                    'total_amount'    => 0,
                    'status'          => $status,
                    'shipping_method' => $ship['method'],
                    'shipping_cost'   => $ship['cost'],
                    'tracking_number' => in_array($status, ['shipped', 'completed']) ? 'SPX' . rand(100000000, 999999999) . 'ID' : null,
                    'created_at'      => $createdAt,
                    'updated_at'      => $createdAt,
                ]);

                // Pilih 1 - 3 produk dari kategori berbeda
                $selectedCategories = ['Mesin', 'CVT', 'Pengereman', 'Kelistrikan'];
                shuffle($selectedCategories);
                $numItems = rand(1, 2);
                $subtotal = 0;

                for ($k = 0; $k < $numItems; $k++) {
                    $catName = $selectedCategories[$k];
                    $catPool = $products->where('category', $catName)->values();
                    if ($catPool->isEmpty()) {
                        $catPool = $products;
                    }

                    $prod = $catPool->random();
                    $qty = rand(1, 2);
                    $subtotal += ($prod->price * $qty);

                    OrderItem::create([
                        'order_id'              => $order->id,
                        'product_id'            => $prod->id,
                        'qty'                   => $qty,
                        'price'                 => $prod->price,
                        'product_name_snapshot' => $prod->name,
                        'price_snapshot'        => $prod->price,
                        'created_at'            => $createdAt,
                        'updated_at'            => $createdAt,
                    ]);
                }

                $totalAmount = $subtotal + $ship['cost'];
                $order->update(['total_amount' => $totalAmount]);

                // Jurnal Akuntansi SIA jika lunas/selesai
                if (in_array($status, ['paid', 'packed', 'shipped', 'completed'])) {
                    DB::table('journal_entries')->insert([
                        [
                            'order_id'     => $order->id,
                            'account_name' => 'Piutang Gateway / Kas Toko',
                            'debit'        => $totalAmount,
                            'credit'       => 0,
                            'created_at'   => $createdAt,
                            'updated_at'   => $createdAt,
                        ],
                        [
                            'order_id'     => $order->id,
                            'account_name' => 'Pendapatan Penjualan Suku Cadang',
                            'debit'        => 0,
                            'credit'       => $totalAmount,
                            'created_at'   => $createdAt,
                            'updated_at'   => $createdAt,
                        ]
                    ]);
                }

                // Audit Log Status
                DB::table('order_status_logs')->insert([
                    'order_id'    => $order->id,
                    'from_status' => 'pending',
                    'to_status'   => $status,
                    'actor_type'  => 'system',
                    'reason_code' => 'INITIAL_CHECKOUT',
                    'user_id'     => null,
                    'created_at'  => $createdAt,
                    'updated_at'  => $createdAt,
                ]);
            }
        }
    }
}
