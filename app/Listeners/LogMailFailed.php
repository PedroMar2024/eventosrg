<?php

namespace App\Listeners;

use Illuminate\Mail\Events\MailFailed;
use Illuminate\Support\Facades\Log;

class LogMailFailed
{
    public function handle(MailFailed $event): void
    {
        Log::error('MAIL failed [listener]', [
            'to'    => $event->data['to'] ?? null,
            'error' => $event->throwable?->getMessage(),
        ]);
    }
}
