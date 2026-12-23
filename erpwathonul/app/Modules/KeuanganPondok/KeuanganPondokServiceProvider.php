<?php

namespace App\Modules\KeuanganPondok;

use App\Modules\KeuanganPondok\Models\FeeType;
use App\Modules\KeuanganPondok\Models\PaymentTransaction;
use App\Modules\KeuanganPondok\Models\StudentInvoice;
use App\Modules\KeuanganPondok\Policies\FeeTypePolicy;
use App\Modules\KeuanganPondok\Policies\PaymentTransactionPolicy;
use App\Modules\KeuanganPondok\Policies\StudentInvoicePolicy;
use App\Modules\KeuanganPondok\Services\Contracts\PaymentGatewayDriverInterface;
use App\Modules\KeuanganPondok\Services\ManualCashierGatewayDriver;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

/**
 * Registers KeuanganPondok bindings, policies, routes, and Livewire components.
 */
class KeuanganPondokServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        if (interface_exists(PaymentGatewayDriverInterface::class) && class_exists(ManualCashierGatewayDriver::class)) {
            $this->app->bind(PaymentGatewayDriverInterface::class, ManualCashierGatewayDriver::class);
        }
    }

    public function boot(): void
    {
        $policies = [
            FeeType::class => FeeTypePolicy::class,
            StudentInvoice::class => StudentInvoicePolicy::class,
            PaymentTransaction::class => PaymentTransactionPolicy::class,
        ];

        foreach ($policies as $model => $policy) {
            if (class_exists($model) && class_exists($policy)) {
                Gate::policy($model, $policy);
            }
        }

        if (file_exists(__DIR__.'/routes.php')) {
            Route::middleware('web')->group(__DIR__.'/routes.php');
        }

        if (class_exists(Livewire::class)) {
            $component = \App\Modules\KeuanganPondok\Livewire\InvoiceDirectory::class;
            if (class_exists($component)) {
                Livewire::component('keuangan-pondok.invoice-directory', $component);
            }
        }
    }
}
