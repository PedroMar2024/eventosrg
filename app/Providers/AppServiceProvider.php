<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Services\Payments\PaymentGatewayInterface;
use App\Services\Payments\FakePaymentGateway;
use App\Services\Payments\MercadoPagoGateway;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // 🔧 Por ahora SIEMPRE bindear al fake, sin condicionales.
        //$this->app->bind(PaymentGatewayInterface::class, FakePaymentGateway::class);
        $this->app->bind(PaymentGatewayInterface::class, MercadoPagoGateway::class);
    }

    public function boot(): void {}
}

