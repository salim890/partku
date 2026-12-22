<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Add access_token to orders (64-char random hex token to close IDOR)
        Schema::table('orders', function (Blueprint $table) {
            if (!Schema::hasColumn('orders', 'access_token')) {
                $table->string('access_token', 64)->nullable()->unique()->after('order_number');
            }
        });

        // Backfill existing orders without access_token
        DB::table('orders')->whereNull('access_token')->orderBy('id')->chunk(100, function ($rows) {
            foreach ($rows as $row) {
                DB::table('orders')->where('id', $row->id)->update([
                    'access_token' => bin2hex(random_bytes(32)),
                ]);
            }
        });

        // 2. Standardize legacy Indonesian order status values to English enums
        $map = [
            'dikirim'      => 'shipped',
            'selesai'      => 'completed',
            'dikemas'      => 'packed',
            'lunas'        => 'paid',
            'batal'        => 'cancelled',
            'dibatalkan'   => 'cancelled',
            'retur'        => 'returned',
            'pengembalian' => 'returned',
        ];
        foreach ($map as $legacy => $standard) {
            DB::table('orders')->where('status', $legacy)->update(['status' => $standard]);
        }

        // 3. Add OTP security columns (attempt limit & resend cooldown)
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'otp_attempts')) {
                $table->unsignedTinyInteger('otp_attempts')->default(0)->after('otp_expires_at');
            }
            if (!Schema::hasColumn('users', 'otp_last_sent_at')) {
                $table->timestamp('otp_last_sent_at')->nullable()->after('otp_attempts');
            }
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (Schema::hasColumn('orders', 'access_token')) {
                $table->dropColumn('access_token');
            }
        });

        Schema::table('users', function (Blueprint $table) {
            $cols = array_filter(['otp_attempts', 'otp_last_sent_at'], fn ($c) => Schema::hasColumn('users', $c));
            if ($cols) {
                $table->dropColumn($cols);
            }
        });
    }
};
