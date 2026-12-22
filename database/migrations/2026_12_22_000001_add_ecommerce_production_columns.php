<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'phone')) {
                $table->string('phone', 30)->nullable()->after('email');
            }
        });

        Schema::table('products', function (Blueprint $table) {
            if (!Schema::hasColumn('products', 'stock_in')) {
                $table->integer('stock_in')->default(0)->after('stock');
            }
            if (!Schema::hasColumn('products', 'image_data')) {
                $table->longText('image_data')->nullable()->after('image');
            }
        });

        // Initialize stock_in to current stock for existing products where stock_in is 0
        if (Schema::hasColumn('products', 'stock_in')) {
            DB::table('products')->where('stock_in', 0)->update([
                'stock_in' => DB::raw('stock'),
            ]);
        }

        Schema::table('orders', function (Blueprint $table) {
            if (!Schema::hasColumn('orders', 'payment_proof_data')) {
                $table->longText('payment_proof_data')->nullable()->after('payment_proof');
            }
            if (!Schema::hasColumn('orders', 'courier_name')) {
                $table->string('courier_name', 80)->nullable()->after('shipping_method');
            }
            if (!Schema::hasColumn('orders', 'return_reason')) {
                $table->text('return_reason')->nullable()->after('tracking_number');
            }
            if (!Schema::hasColumn('orders', 'paid_at')) {
                $table->timestamp('paid_at')->nullable();
            }
            if (!Schema::hasColumn('orders', 'packed_at')) {
                $table->timestamp('packed_at')->nullable();
            }
            if (!Schema::hasColumn('orders', 'shipped_at')) {
                $table->timestamp('shipped_at')->nullable();
            }
            if (!Schema::hasColumn('orders', 'completed_at')) {
                $table->timestamp('completed_at')->nullable();
            }
            if (!Schema::hasColumn('orders', 'cancelled_at')) {
                $table->timestamp('cancelled_at')->nullable();
            }
            if (!Schema::hasColumn('orders', 'returned_at')) {
                $table->timestamp('returned_at')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'phone')) {
                $table->dropColumn('phone');
            }
        });

        Schema::table('products', function (Blueprint $table) {
            $cols = array_filter(['stock_in', 'image_data'], fn ($c) => Schema::hasColumn('products', $c));
            if ($cols) {
                $table->dropColumn($cols);
            }
        });

        Schema::table('orders', function (Blueprint $table) {
            $cols = array_filter([
                'payment_proof_data', 'courier_name', 'return_reason',
                'paid_at', 'packed_at', 'shipped_at', 'completed_at', 'cancelled_at', 'returned_at',
            ], fn ($c) => Schema::hasColumn('orders', $c));
            if ($cols) {
                $table->dropColumn($cols);
            }
        });
    }
};
