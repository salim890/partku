<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class WebhookController extends Controller
{
    public function handleLogistics(Request $request)
    {
        if (!$this->hasValidSignature($request)) {
            Log::warning('Logistics webhook signature tidak valid dari IP: ' . $request->ip());
            return response()->json(['message' => 'Invalid Signature'], 401);
        }

        $request->validate([
            'order_number'    => 'required|string|max:80',
            'tracking_number' => 'required|string|max:120',
        ]);

        $order = Order::where('order_number', $request->order_number)->first();
        if (!$order) {
            return response()->json(['message' => 'Order Not Found'], 404);
        }

        $oldStatus = $order->status;

        $order->update([
            'status'          => 'shipped',
            'tracking_number' => trim($request->tracking_number),
        ]);

        DB::table('order_status_logs')->insert([
            'order_id'    => $order->id,
            'from_status' => $oldStatus,
            'to_status'   => 'shipped',
            'actor_type'  => 'webhook',
            'reason_code' => 'COURIER_PICKED_UP',
            'user_id'     => null,
            'created_at'  => now(),
            'updated_at'  => now(),
        ]);

        return response()->json(['message' => 'Logistics Webhook Processed']);
    }

    public function handlePayment(Request $request)
    {
        if (!$this->hasValidSignature($request)) {
            Log::warning('Payment webhook signature tidak valid dari IP: ' . $request->ip());
            return response()->json(['message' => 'Invalid Signature'], 401);
        }

        $request->validate([
            'event_id'     => 'required|string|max:120',
            'order_number' => 'required|string|max:80',
            'status'       => 'required|in:paid,failed',
        ]);

        $eventId = $request->event_id;
        $orderNumber = $request->order_number;
        $status = $request->status;

        // Idempotency Check
        $alreadyProcessed = DB::table('webhook_logs')->where('event_id', $eventId)->exists();
        if ($alreadyProcessed) {
            return response()->json(['message' => 'Duplicate Event, Ignored'], 200);
        }

        $order = Order::where('order_number', $orderNumber)->first();
        if (!$order) {
            return response()->json(['message' => 'Order Not Found'], 404);
        }

        DB::beginTransaction();
        try {
            $oldStatus = $order->status;
            $order->update(['status' => $status]);

            DB::table('order_status_logs')->insert([
                'order_id'    => $order->id,
                'from_status' => $oldStatus,
                'to_status'   => $status,
                'actor_type'  => 'webhook',
                'reason_code' => 'PG_NOTIFICATION',
                'user_id'     => null,
                'created_at'  => now(),
                'updated_at'  => now(),
            ]);

            DB::table('webhook_logs')->insert([
                'event_id'   => $eventId,
                'event_type' => 'payment.' . $status,
                'payload'    => $request->getContent(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            if ($status === 'paid' && $oldStatus !== 'paid') {
                DB::table('journal_entries')->insert([
                    ['order_id' => $order->id, 'account_name' => 'Piutang Gateway', 'debit' => $order->total_amount, 'credit' => 0, 'created_at' => now(), 'updated_at' => now()],
                    ['order_id' => $order->id, 'account_name' => 'Pendapatan Penjualan', 'debit' => 0, 'credit' => $order->total_amount, 'created_at' => now(), 'updated_at' => now()],
                ]);
            }

            DB::commit();
            return response()->json(['message' => 'Webhook Processed Successfully'], 200);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Webhook error: ' . $e->getMessage());
            return response()->json(['message' => 'Internal Server Error'], 500);
        }
    }

    private function hasValidSignature(Request $request): bool
    {
        $signature = $request->header('X-Signature');
        if (!is_string($signature) || $signature === '') {
            return false;
        }

        $secret = (string) config('services.webhook.secret', 'rahasia_partku_123');
        $expectedSignature = hash_hmac('sha256', $request->getContent(), $secret);

        return hash_equals($expectedSignature, $signature);
    }
}
