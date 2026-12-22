<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class WebhookController extends Controller
{
    public function handleLogistics(Request $request)
    {
        $sigError = $this->validateSignatureOrFail($request);
        if ($sigError) {
            return $sigError;
        }

        $validated = $request->validate([
            'event_id'        => 'required|string|max:120',
            'order_number'    => 'required|string|max:80',
            'tracking_number' => 'required|string|max:120',
            'courier_name'    => 'nullable|string|max:80',
        ]);

        $eventId = trim($validated['event_id']);

        if (DB::table('webhook_logs')->where('event_id', $eventId)->exists()) {
            return response()->json(['message' => 'Duplicate Event, Ignored'], 200);
        }

        $order = Order::where('order_number', trim($validated['order_number']))->first();
        if (!$order) {
            return response()->json(['message' => 'Order Not Found'], 404);
        }

        try {
            DB::transaction(function () use ($order, $validated, $eventId, $request) {
                $lockedOrder = Order::where('id', $order->id)->lockForUpdate()->first();
                $oldStatusEnum = OrderStatus::normalize((string) $lockedOrder->status);

                if (!in_array($oldStatusEnum, [OrderStatus::PAID, OrderStatus::PACKED, OrderStatus::SHIPPED], true)) {
                    throw new \DomainException('INVALID_TRANSITION');
                }

                // Store idempotency record first inside transaction
                DB::table('webhook_logs')->insert([
                    'event_id'   => $eventId,
                    'event_type' => 'logistics.shipped',
                    'payload'    => $request->getContent(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $lockedOrder->update([
                    'status'          => OrderStatus::SHIPPED->value,
                    'tracking_number' => trim($validated['tracking_number']),
                    'courier_name'    => !empty($validated['courier_name'])
                        ? trim($validated['courier_name'])
                        : ($lockedOrder->courier_name ?: $lockedOrder->shipping_method),
                    'shipped_at'      => $lockedOrder->shipped_at ?: now(),
                ]);

                if (\Schema::hasTable('order_status_logs')) {
                    DB::table('order_status_logs')->insert([
                        'order_id'    => $lockedOrder->id,
                        'from_status' => $oldStatusEnum->value,
                        'to_status'   => OrderStatus::SHIPPED->value,
                        'actor_type'  => 'webhook',
                        'reason_code' => 'COURIER_PICKED_UP',
                        'user_id'     => null,
                        'created_at'  => now(),
                        'updated_at'  => now(),
                    ]);
                }
            });

            return response()->json(['message' => 'Logistics Webhook Processed'], 200);
        } catch (QueryException $e) {
            // Unique constraint race condition on event_id
            if (str_contains(strtolower($e->getMessage()), 'unique') || str_contains(strtolower($e->getMessage()), 'duplicate')) {
                return response()->json(['message' => 'Duplicate Event, Ignored'], 200);
            }
            Log::error('Logistics webhook DB error', ['event_id' => $eventId, 'error' => $e->getMessage()]);
            return response()->json(['message' => 'Internal Server Error'], 500);
        } catch (\DomainException $e) {
            return response()->json(['message' => 'Order status transition not allowed'], 409);
        } catch (\Throwable $e) {
            Log::error('Logistics webhook error', ['event_id' => $eventId, 'error' => $e->getMessage()]);
            return response()->json(['message' => 'Internal Server Error'], 500);
        }
    }

    public function handlePayment(Request $request)
    {
        $sigError = $this->validateSignatureOrFail($request);
        if ($sigError) {
            return $sigError;
        }

        $validated = $request->validate([
            'event_id'     => 'required|string|max:120',
            'order_number' => 'required|string|max:80',
            'status'       => 'required|in:paid,failed',
        ]);

        $eventId = trim($validated['event_id']);
        $incomingStatus = $validated['status'];

        if (DB::table('webhook_logs')->where('event_id', $eventId)->exists()) {
            return response()->json(['message' => 'Duplicate Event, Ignored'], 200);
        }

        $order = Order::with('items')->where('order_number', trim($validated['order_number']))->first();
        if (!$order) {
            return response()->json(['message' => 'Order Not Found'], 404);
        }

        try {
            DB::transaction(function () use ($order, $incomingStatus, $eventId, $request) {
                $lockedOrder = Order::with('items')->where('id', $order->id)->lockForUpdate()->first();
                $oldStatusEnum = OrderStatus::normalize((string) $lockedOrder->status);
                $targetStatus = $incomingStatus === 'paid' ? OrderStatus::PAID : OrderStatus::CANCELLED;

                if ($oldStatusEnum->isFinal()) {
                    throw new \DomainException('FINAL_STATUS');
                }

                // Store idempotency record first inside transaction
                DB::table('webhook_logs')->insert([
                    'event_id'   => $eventId,
                    'event_type' => 'payment.' . $incomingStatus,
                    'payload'    => $request->getContent(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                if ($targetStatus === OrderStatus::CANCELLED && $oldStatusEnum !== OrderStatus::CANCELLED) {
                    OrderService::restoreStock($lockedOrder);
                }

                $update = ['status' => $targetStatus->value];
                if ($targetStatus === OrderStatus::PAID && !$lockedOrder->paid_at) {
                    $update['paid_at'] = now();
                } elseif ($targetStatus === OrderStatus::CANCELLED && !$lockedOrder->cancelled_at) {
                    $update['cancelled_at'] = now();
                }
                $lockedOrder->update($update);

                if (\Schema::hasTable('order_status_logs')) {
                    DB::table('order_status_logs')->insert([
                        'order_id'    => $lockedOrder->id,
                        'from_status' => $oldStatusEnum->value,
                        'to_status'   => $targetStatus->value,
                        'actor_type'  => 'webhook',
                        'reason_code' => 'PG_NOTIFICATION',
                        'user_id'     => null,
                        'created_at'  => now(),
                        'updated_at'  => now(),
                    ]);
                }

                if ($targetStatus === OrderStatus::PAID && $oldStatusEnum !== OrderStatus::PAID && \Schema::hasTable('journal_entries')) {
                    DB::table('journal_entries')->insert([
                        ['order_id' => $lockedOrder->id, 'account_name' => 'Piutang Gateway', 'debit' => $lockedOrder->total_amount, 'credit' => 0, 'created_at' => now(), 'updated_at' => now()],
                        ['order_id' => $lockedOrder->id, 'account_name' => 'Pendapatan Penjualan', 'debit' => 0, 'credit' => $lockedOrder->total_amount, 'created_at' => now(), 'updated_at' => now()],
                    ]);
                }
            });

            return response()->json(['message' => 'Webhook Processed Successfully'], 200);
        } catch (QueryException $e) {
            if (str_contains(strtolower($e->getMessage()), 'unique') || str_contains(strtolower($e->getMessage()), 'duplicate')) {
                return response()->json(['message' => 'Duplicate Event, Ignored'], 200);
            }
            Log::error('Payment webhook DB error', ['event_id' => $eventId, 'error' => $e->getMessage()]);
            return response()->json(['message' => 'Internal Server Error'], 500);
        } catch (\DomainException $e) {
            return response()->json(['message' => 'Order is already in final status'], 409);
        } catch (\Throwable $e) {
            Log::error('Payment webhook error', ['event_id' => $eventId, 'error' => $e->getMessage()]);
            return response()->json(['message' => 'Internal Server Error'], 500);
        }
    }

    private function validateSignatureOrFail(Request $request)
    {
        $secret = (string) config('services.webhook.secret', '');
        if ($secret === '') {
            Log::error('WEBHOOK_SECRET is not configured in environment.');
            return response()->json(['message' => 'Webhook authentication not configured'], 503);
        }

        $signature = $request->header('X-Signature');
        if (!is_string($signature) || $signature === '') {
            Log::warning('Webhook missing X-Signature header from IP: ' . $request->ip());
            return response()->json(['message' => 'Invalid Signature'], 401);
        }

        $expectedSignature = hash_hmac('sha256', $request->getContent(), $secret);
        if (!hash_equals($expectedSignature, $signature)) {
            Log::warning('Webhook signature mismatch from IP: ' . $request->ip());
            return response()->json(['message' => 'Invalid Signature'], 401);
        }

        return null;
    }
}
