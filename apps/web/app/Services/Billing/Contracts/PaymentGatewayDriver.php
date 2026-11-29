<?php

namespace App\Services\Billing\Contracts;

use App\Models\Invoice;

/**
 * Kontrak abstraksi Payment Gateway untuk Fase 2 SaaS (Midtrans, Tripay, Duitku, Xendit).
 */
interface PaymentGatewayDriver
{
    /**
     * Membuat transaksi pembayaran baru dan mengembalikan URL checkout + referensi gateway.
     *
     * @return array{reference: string, payment_url: string, raw?: array<string, mixed>}
     */
    public function createCheckout(Invoice $invoice, array $options = []): array;

    /**
     * Memverifikasi tanda tangan callback/webhook dari Payment Gateway.
     */
    public function verifyWebhookSignature(string $rawPayload, array $headers): bool;
}
