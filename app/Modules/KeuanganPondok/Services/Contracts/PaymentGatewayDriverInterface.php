<?php

namespace App\Modules\KeuanganPondok\Services\Contracts;

use App\Modules\KeuanganPondok\Models\StudentInvoice;

/**
 * Contract enabling seamless addition of external payment gateway drivers without changing invoice ledgers.
 */
interface PaymentGatewayDriverInterface
{
    public function channel(): string;

    public function gatewayCode(): ?string;

    /**
     * Build gateway-ready metadata payload for a payment transaction.
     *
     * @param  array<string, mixed>  $input
     * @return array{
     *     channel: string,
     *     gateway_code: ?string,
     *     gateway_transaction_id: ?string,
     *     gateway_payload: ?array<string, mixed>
     * }
     */
    public function buildTransactionMetadata(StudentInvoice $invoice, array $input): array;
}
