<?php

namespace App\Listeners;

use App\Events\OrderPaid;
use App\Jobs\IssueTickets;
use Illuminate\Contracts\Queue\ShouldQueue;

class EnqueueTicketIssuance implements ShouldQueue
{
    public function handle(OrderPaid $event): void
    {
        // 👈 El Job va a recibir el MODELO Order (no un int)
        IssueTickets::dispatch($event->order)
            ->afterCommit()
            ->onQueue('default');
    }
}
