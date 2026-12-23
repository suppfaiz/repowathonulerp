<?php

namespace Tests\Unit;

use App\Modules\KeuanganPondok\Models\StudentInvoice;
use App\Modules\KeuanganPondok\Services\Contracts\PaymentGatewayDriverInterface;
use App\Modules\KeuanganPondok\Services\FinanceService;
use App\Modules\KeuanganPondok\Services\ManualCashierGatewayDriver;
use App\Modules\SystemSettingsAudit\Services\AuditLogService;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class FinanceCalculationAndGatewayTest extends TestCase
{
    public function test_it_calculates_net_amount_with_scholarship_discount(): void
    {
        $service = new FinanceService(
            new ManualCashierGatewayDriver(),
            app(AuditLogService::class),
        );

        $this->assertSame(400000.0, $service->calculateNetAmount(500000.0, 100000.0));
        $this->assertSame(0.0, $service->calculateNetAmount(300000.0, 500000.0));
    }

    public function test_it_rejects_negative_gross_or_discount_amounts(): void
    {
        $service = new FinanceService(
            new ManualCashierGatewayDriver(),
            app(AuditLogService::class),
        );

        $this->expectException(ValidationException::class);
        $service->calculateNetAmount(500000.0, -1000.0);
    }

    public function test_manual_cashier_driver_implements_gateway_extensibility_contract(): void
    {
        $driver = app(PaymentGatewayDriverInterface::class);
        $invoice = new StudentInvoice(['invoice_number' => 'INV-20261119-ABCDEF']);

        $meta = $driver->buildTransactionMetadata($invoice, ['reference_number' => 'TRX-9981']);

        $this->assertInstanceOf(ManualCashierGatewayDriver::class, $driver);
        $this->assertSame('manual_cashier', $meta['channel']);
        $this->assertNull($meta['gateway_code']);
        $this->assertSame('TRX-9981', $meta['gateway_payload']['reference_number']);
    }
}
