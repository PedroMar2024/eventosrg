<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class PagoFueraDeTerminoMail extends Mailable
{
    use Queueable, SerializesModels;

    public $order;
    public $destino;

    public function __construct($order, $destino = 'usuario')
    {
        $this->order = $order;
        $this->destino = $destino;
    }

    public function build()
    {
        if ($this->destino === 'admin') {
            return $this->subject('Pago fuera de término y sin stock - Orden: ' . $this->order->uuid)
                ->markdown('emails.pago_fuera_termino_admin');
        } else {
            return $this->subject('No pudimos asignar tus entradas - Orden: ' . $this->order->uuid)
                ->markdown('emails.pago_fuera_termino_usuario');
        }
    }
}