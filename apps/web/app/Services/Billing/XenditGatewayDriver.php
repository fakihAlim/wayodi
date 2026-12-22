<?php

namespace App\Services\Billing;

use App\Models\Invoice;
use App\Services\Billing\Contracts\PaymentGatewayDriver;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class XenditGatewayDriver implements PaymentGatewayDriver
{
    public function createCheckout(Invoice $invoice, array $options = []): array
    {
        $secretKey = (string) config('wagateway.xendit.secret_key', '');
        if ($secretKey === '') {
            throw new RuntimeException('XENDIT_SECRET_KEY belum dikonfigurasi di file .env server.');
        }

        $baseUrl = rtrim((string) config('wagateway.xendit.base_url', 'https://api.xendit.co'), '/');
        $duration = max(300, (int) config('wagateway.xendit.invoice_duration', 86400));
        $currency = strtoupper((string) ($invoice->currency ?: config('wagateway.xendit.currency', 'IDR')));

        $planName = $invoice->plan?->name ?? 'Paket Langganan';
        $payload = [
            'external_id' => $invoice->invoice_number,
            'amount' => (int) $invoice->amount,
            'currency' => $currency,
            'description' => "Langganan {$planName} — WA Gateway Yodi ({$invoice->invoice_number})",
            'invoice_duration' => $duration,
        ];

        if (! empty($options['payer_email'])) {
            $payload['payer_email'] = (string) $options['payer_email'];
        }
        if (! empty($options['success_redirect_url'])) {
            $payload['success_redirect_url'] = (string) $options['success_redirect_url'];
        }
        if (! empty($options['failure_redirect_url'])) {
            $payload['failure_redirect_url'] = (string) $options['failure_redirect_url'];
        }

        $resp = Http::withBasicAuth($secretKey, '')
            ->acceptJson()
            ->timeout(20)
            ->post("{$baseUrl}/v2/invoices", $payload);

        if (! $resp->successful()) {
            $errMsg = (string) ($resp->json('message') ?? $resp->body() ?: 'Gagal membuat invoice Xendit.');
            throw new RuntimeException("Xendit error ({$resp->status()}): {$errMsg}");
        }

        $data = $resp->json() ?? [];
        $reference = (string) ($data['id'] ?? '');
        $paymentUrl = (string) ($data['invoice_url'] ?? '');

        if ($reference === '' || $paymentUrl === '') {
            throw new RuntimeException('Respons Xendit tidak menyertakan id atau invoice_url.');
        }

        return [
            'reference' => $reference,
            'payment_url' => $paymentUrl,
            'raw' => $data,
        ];
    }

    public function verifyWebhookSignature(string $rawPayload, array $headers): bool
    {
        $expectedToken = (string) config('wagateway.xendit.webhook_token', '');
        if ($expectedToken === '') {
            return false;
        }

        $normalized = [];
        foreach ($headers as $key => $value) {
            $normalized[strtolower((string) $key)] = is_array($value) ? (string) ($value[0] ?? '') : (string) $value;
        }

        $provided = $normalized['x-callback-token'] ?? '';

        return $provided !== '' && hash_equals($expectedToken, $provided);
    }
}
