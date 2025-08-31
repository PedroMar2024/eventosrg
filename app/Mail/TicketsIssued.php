<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;

class TicketsIssued extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Order $order,
        public string $relativePdfPath // 'tickets/{ORDER_UUID}.pdf'
    ) {}

    public function build()
    {
        $this->from(config('mail.from.address'), config('mail.from.name'))
             ->subject('Tus entradas')
             ->view('emails.tickets')
             ->with([
                 'order'       => $this->order,
                 'downloadUrl' => route('tickets.download', ['order' => $this->order->uuid]),
             ]);

             if (\Storage::disk('private')->exists($this->relativePdfPath)) {
                $this->attachFromStorageDisk(
                    'private',
                    $this->relativePdfPath,
                    'Entradas.pdf',
                    ['mime' => 'application/pdf']
                );
            }

        return $this;
    }
}
