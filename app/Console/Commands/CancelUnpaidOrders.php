<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Order;
use App\Services\OrderService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class CancelUnpaidOrders extends Command
{
    // Nama perintah yang akan dipanggil oleh scheduler
    protected $signature = 'orders:cancel-unpaid';
    protected $description = 'Membatalkan pesanan yang belum dibayar setelah 24 jam dan mengembalikan stok produk';

    public function handle()
    {
        $unpaidOrders = Order::with('items')
            ->where('status', 'pending')
            ->where('created_at', '<', Carbon::now()->subHours(24))
            ->get();

        $count = 0;
        foreach ($unpaidOrders as $order) {
            DB::transaction(function () use ($order) {
                OrderService::restoreStock($order);
                $order->update([
                    'status'       => 'cancelled',
                    'cancelled_at' => now(),
                ]);
            });
            $count++;
        }

        $this->info("Berhasil membatalkan {$count} pesanan kedaluwarsa dan mengembalikan stoknya.");
    }
}