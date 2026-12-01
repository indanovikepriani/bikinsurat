<?php

namespace App\Services;

use App\Models\PaymentTransaction;
use App\Models\SystemErrorLog;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class MidtransQrisService
{
    public function isConfigured(): bool
    {
        return filled(config('services.midtrans.server_key'));
    }

    public function createQris(PaymentTransaction $transaction): array
    {
        if (! $this->isConfigured()) {
            return $this->simulatedPayload($transaction);
        }

        try {
            $response = Http::withBasicAuth(config('services.midtrans.server_key'), '')
                ->acceptJson()
                ->timeout(30)
                ->post($this->baseUrl().'/v2/charge', [
                    'payment_type' => 'qris',
                    'transaction_details' => [
                        'order_id' => $transaction->order_id,
                        'gross_amount' => $transaction->amount,
                    ],
                    'qris' => [
                        'acquirer' => 'gopay',
                    ],
                ]);

            if ($response->successful()) {
                $payload = $response->json();
                $actions = collect($payload['actions'] ?? []);
                $qrUrl = $actions->firstWhere('name', 'generate-qr-code')['url'] ?? null;

                if (filled($payload['qr_string'] ?? null) || filled($qrUrl)) {
                    return [
                        'provider' => 'midtrans',
                        'qr_payload' => $payload['qr_string'] ?? null,
                        'qr_url' => $qrUrl,
                        'status' => $payload['transaction_status'] ?? 'pending',
                    ];
                }
            }

            SystemErrorLog::record('error', 'Midtrans gagal membuat QRIS.', 'midtrans', [
                'status' => $response->status(),
                'body' => Str::limit($response->body(), 1000),
            ]);
        } catch (\Throwable $error) {
            SystemErrorLog::record('error', 'Koneksi Midtrans gagal: '.$error->getMessage(), 'midtrans');
        }

        return $this->simulatedPayload($transaction);
    }

    public function checkStatus(PaymentTransaction $transaction): string
    {
        if ($transaction->provider !== 'midtrans' || ! $this->isConfigured()) {
            return $transaction->status;
        }

        try {
            $response = Http::withBasicAuth(config('services.midtrans.server_key'), '')
                ->acceptJson()
                ->timeout(20)
                ->get($this->baseUrl().'/v2/'.$transaction->order_id.'/status');

            if ($response->successful()) {
                $status = $response->json('transaction_status');
                $mapped = match ($status) {
                    'capture', 'settlement' => 'success',
                    'deny', 'cancel', 'expire', 'failure' => 'failed',
                    default => 'pending',
                };

                if ($mapped === 'success' && ! $transaction->paid_at) {
                    $transaction->forceFill([
                        'status' => 'success',
                        'paid_at' => now(),
                    ])->save();
                } elseif ($mapped === 'failed') {
                    $transaction->forceFill(['status' => 'failed'])->save();
                }

                return $mapped;
            }
        } catch (\Throwable $error) {
            SystemErrorLog::record('warning', 'Gagal mengecek status Midtrans: '.$error->getMessage(), 'midtrans');
        }

        return $transaction->status;
    }

    private function simulatedPayload(PaymentTransaction $transaction): array
    {
        return [
            'provider' => 'simulated',
            'qr_payload' => 'SIM-QRIS|'.$transaction->order_id.'|'.$transaction->amount.'|BIKINSURAT',
            'qr_url' => null,
            'status' => 'pending',
        ];
    }

    private function baseUrl(): string
    {
        return config('services.midtrans.is_production')
            ? 'https://api.midtrans.com'
            : 'https://api.sandbox.midtrans.com';
    }
}
