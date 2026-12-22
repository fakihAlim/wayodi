<?php

namespace App\Http\Controllers\Api\Webhooks;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Services\Billing\BillingService;
use App\Services\Billing\XenditGatewayDriver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class XenditWebhookController extends Controller
{
    public function handle(Request $request, XenditGatewayDriver $driver, BillingService $billing): JsonResponse
    {
        $rawBody = $request->getContent();
        if (! $driver->verifyWebhookSignature($rawBody, $request->headers->all())) {
            return response()->json(['success' => false, 'error' => 'Invalid callback token'], 401);
        }

        $externalId = (string) $request->input('external_id', '');
        $xenditId = (string) $request->input('id', '');
        $status = strtoupper((string) $request->input('status', ''));

        if ($externalId === '' && $xenditId === '') {
            return response()->json(['success' => false, 'error' => 'Missing invoice identifier'], 422);
        }

        $invoice = Invoice::query()
            ->when($externalId !== '', fn ($q) => $q->where('invoice_number', $externalId))
            ->when($externalId === '' && $xenditId !== '', fn ($q) => $q->where('gateway_reference', $xenditId))
            ->first();

        if (! $invoice) {
            return response()->json(['success' => true, 'ignored' => 'invoice_not_found']);
        }

        if (in_array($status, ['PAID', 'SETTLED'], true)) {
            $billing->markInvoicePaid($invoice, $request->all());
        } elseif ($status === 'EXPIRED' && $invoice->status === 'pending') {
            $invoice->update(['status' => 'expired']);
        }

        return response()->json(['success' => true]);
    }
}
