<?php

namespace App\Listeners;

use Illuminate\Mail\Events\MessageSending;
use Illuminate\Support\Facades\Log;

class LogMailSending
{
    public function handle(MessageSending $event): void
    {
        Log::info('MAIL sending [listener]', [
            'to'      => array_map(fn($a) => $a->getAddress(), $event->message->getTo() ?? []),
            'subject' => $event->message->getSubject(),
        ]);
    }
}
