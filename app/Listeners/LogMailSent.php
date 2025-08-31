<?php

namespace App\Listeners;

use Illuminate\Mail\Events\MessageSent;
use Illuminate\Support\Facades\Log;

class LogMailSent
{
    public function handle(MessageSent $event): void
    {
        Log::info('MAIL sent [listener]', [
            'to'      => array_map(fn($a) => $a->getAddress(), $event->message->getTo() ?? []),
            'subject' => $event->message->getSubject(),
        ]);
    }
}
