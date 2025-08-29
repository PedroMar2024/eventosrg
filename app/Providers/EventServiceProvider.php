<?php

namespace App\Providers;

use App\Events\OrderPaid;
use App\Listeners\EnqueueTicketIssuance;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;

class EventServiceProvider extends ServiceProvider
{
    protected $listen = [
        OrderPaid::class => [
            EnqueueTicketIssuance::class,
        ],
    ];

    public function shouldDiscoverEvents(): bool
    {
        return false; // usamos mapeo explícito arriba
    }
}
