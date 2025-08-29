<?php

namespace App\Listeners;

use App\Events\OrderPaid;
use App\Jobs\IssueTickets;
use Illuminate\Contracts\Queue\ShouldQueue;

class EnqueueTicketIssuance implements ShouldQueue
{
    public function handle(OrderPaid $event): void
    {
        IssueTickets::dispatch($event->order)->onQueue('default');
    }
}
