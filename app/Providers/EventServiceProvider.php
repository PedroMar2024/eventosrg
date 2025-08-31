<?php

namespace App\Providers;

use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Event;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Mail\Events\MessageSent;
use Illuminate\Mail\Events\MessageFailed;

class EventServiceProvider extends ServiceProvider
{
    protected $listen = [
        MessageSending::class => [
            \App\Listeners\LogMailSending::class,
        ],
        MessageSent::class => [
            \App\Listeners\LogMailSent::class,
        ],
        MessageFailed::class => [
            \App\Listeners\LogMailFailed::class,
        ],
    ];

    public function shouldDiscoverEvents(): bool
    {
        return false;
    }

    public function boot(): void
    {
        // (opcional) logs inline extra
        Event::listen(MessageSending::class, function (MessageSending $e) {
            $to = array_map(fn($a)=>$a->getAddress(), $e->message->getTo() ?? []);
            \Log::info('MAIL sending (boot)', ['to' => $to, 'subject' => $e->message->getSubject()]);
        });

        Event::listen(MessageSent::class, function (MessageSent $e) {
            $to = array_map(fn($a)=>$a->getAddress(), $e->message->getTo() ?? []);
            \Log::info('MAIL sent (boot)', ['to' => $to, 'subject' => $e->message->getSubject()]);
        });

        Event::listen(MessageFailed::class, function (MessageFailed $e) {
            $to = array_map(fn($a)=>$a->getAddress(), $e->message?->getTo() ?? []);
            \Log::error('MAIL failed (boot)', ['to' => $to, 'error' => $e->exception?->getMessage()]);
        });
    }
}
