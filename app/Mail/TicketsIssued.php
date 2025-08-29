<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class TicketsIssued extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Order $order, public string $relativePdfPath) {}

    public function build()
    {
        return $this->subject('Tus entradas')
            ->view('emails.tickets')
            ->attach(storage_path('app/private/'.$this->relativePdfPath));
    }
}
