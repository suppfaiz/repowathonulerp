<?php

namespace App\Modules\KeuanganPondok\Services;

use App\Modules\KeuanganPondok\Models\StudentInvoice;
use App\Modules\KeuanganPondok\Services\Contracts\PaymentGatewayDriverInterface;

/**
 * Phase 6 built-in driver for Bendahara manual cashiering (cash & verified bank transfers).
 */
class ManualCashierGatewayDriver implements PaymentGatewayDriverInterface
{
    public function channel(): string
    {
        return 'manual_cashier';
    }

    public function gatewayCode(): ?string
    {
        return null;
    }

    public function buildTransactionMetadata(StudentInvoice $invoice, array $input): array
    {
        return [
            'channel' => $this->channel(),
            'gateway_code' => $this->gatewayCode(),
            'gateway_transaction_id' => null,
            'gateway_payload' => [
                'driver' => 'manual_cashier',
                'invoice_number' => $invoice->invoice_number,
                'reference_number' => $input['reference_number'] ?? null,
            ],
        ];
    }
}
