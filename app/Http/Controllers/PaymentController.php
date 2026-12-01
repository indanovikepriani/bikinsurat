<?php

namespace App\Http\Controllers;

use App\Models\Letter;
use App\Models\PaymentTransaction;
use App\Services\MidtransQrisService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PaymentController extends Controller
{
    public function createQris(Request $request, MidtransQrisService $midtrans): JsonResponse
    {
        $validated = $request->validate([
            'amount' => ['required', 'integer', 'in:2000,3000,5000'],
            'letter_title' => ['required', 'string', 'max:160'],
            'letter_id' => ['nullable', 'string', 'max:100'],
        ]);

        $transaction = PaymentTransaction::create([
            'user_id' => auth()->id(),
            'order_id' => 'QRIS-'.now()->format('YmdHis').'-'.Str::upper(Str::random(6)),
            'letter_id' => $validated['letter_id'] ?? null,
            'letter_title' => $validated['letter_title'],
            'amount' => $validated['amount'],
            'status' => 'pending',
            'provider' => $midtrans->isConfigured() ? 'midtrans' : 'simulated',
        ]);

        $result = $midtrans->createQris($transaction);

        $transaction->forceFill([
            'provider' => $result['provider'],
            'qr_payload' => $result['qr_payload'],
            'qr_url' => $result['qr_url'],
        ])->save();

        return response()->json([
            'success' => true,
            'order_id' => $transaction->order_id,
            'amount' => $transaction->amount,
            'status' => $transaction->status,
            'provider' => $transaction->provider,
            'qr_payload' => $transaction->qr_payload,
            'qr_url' => $transaction->qr_url,
            'simulated' => $transaction->provider === 'simulated',
            'status_url' => route('api.payment.status', $transaction->order_id),
            'simulate_url' => route('api.payment.simulate', $transaction->order_id),
        ]);
    }

    public function status(string $orderId, MidtransQrisService $midtrans): JsonResponse
    {
        $transaction = PaymentTransaction::where('order_id', $orderId)->firstOrFail();
        $this->authorizeTransaction($transaction);
        $status = $midtrans->checkStatus($transaction);
        $transaction->refresh();

        if ($transaction->isPaid()) {
            $this->markLetterPaid($transaction);
        }

        return response()->json([
            'success' => true,
            'order_id' => $transaction->order_id,
            'status' => $status,
            'paid' => $transaction->isPaid(),
            'paid_at' => optional($transaction->paid_at)->toIso8601String(),
            'provider' => $transaction->provider,
        ]);
    }

    public function simulate(string $orderId): JsonResponse
    {
        $transaction = PaymentTransaction::where('order_id', $orderId)->firstOrFail();
        $this->authorizeTransaction($transaction);

        if (! app()->environment('local') && $transaction->provider !== 'simulated') {
            return response()->json([
                'success' => false,
                'message' => 'Simulasi pembayaran hanya tersedia untuk transaksi simulasi.',
            ], 403);
        }

        if (! $transaction->isPaid()) {
            $transaction->forceFill([
                'status' => 'success',
                'paid_at' => now(),
            ])->save();
        }

        $this->markLetterPaid($transaction);

        return response()->json([
            'success' => true,
            'order_id' => $transaction->order_id,
            'status' => 'success',
            'paid' => true,
            'paid_at' => optional($transaction->paid_at)->toIso8601String(),
        ]);
    }

    private function authorizeTransaction(PaymentTransaction $transaction): void
    {
        if ($transaction->user_id && $transaction->user_id !== auth()->id()) {
            abort(403, 'Transaksi ini bukan milik Anda.');
        }
    }

    private function markLetterPaid(PaymentTransaction $transaction): void
    {
        if (! $transaction->user_id || ! $transaction->letter_id) {
            return;
        }

        Letter::where('user_id', $transaction->user_id)
            ->where('letter_id', $transaction->letter_id)
            ->update([
                'status' => 'paid',
                'payment_order_id' => $transaction->order_id,
                'paid_at' => $transaction->paid_at ?? now(),
            ]);
    }
}
