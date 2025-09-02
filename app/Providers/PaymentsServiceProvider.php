<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Services\Payments\PaymentGatewayInterface;
use App\Services\Payments\MercadoPagoGateway;
// cuando tengas MP real:
// use App\Services\Payments\MercadoPagoGateway;

class PaymentsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // por ahora, siempre fake
        $this->app->bind(PaymentGatewayInterface::class, MercadoPagoGateway::class);
        // luego podés hacer binding condicional por entorno
    }

    public function boot(): void {}
}
