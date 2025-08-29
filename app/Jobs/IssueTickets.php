<?php

namespace App\Jobs;

use App\Models\Order;
use App\Models\Ticket;
use Illuminate\Bus\Queueable;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Mail;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Contracts\Queue\ShouldQueue;


// Usamos BaconQrCode directo para obtener la matriz del QR
use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Encoder\Encoder;

class IssueTickets implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;
    public $tries = 3;      // reintentos
    public $backoff = 10;   // segundos entre reintentos
    public function __construct(public Order $order) {}

    public function handle(): void
    {
        $order = $this->order->fresh(['items']);

        // Si ya hay tickets, no duplicamos
        if ($order->tickets()->exists()) {
            return;
        }

        // 1) Crear tickets y mapear token "plano" por ticket_id
        $qrPlainById = [];
        foreach ($order->items as $item) {
            for ($i = 0; $i < (int)$item->cantidad; $i++) {
                $uuid  = (string) Str::uuid();
                $token = Str::random(32);
                $hash  = hash('sha256', $token);

                $ticket = Ticket::create([
                    'order_item_id' => $item->id,
                    'uuid'          => $uuid,
                    'qr_token_hash' => $hash,
                    'estado'        => 'emitido',
                ]);

                $qrPlainById[$ticket->id] = $token;
            }
        }

        // 2) Generar HTML de QR (rejilla de cuadrados) por ticket_id
        $qrHtmlById = [];
        foreach ($qrPlainById as $ticketId => $data) {
            $qrHtmlById[$ticketId] = $this->buildQrHtmlGrid($data, 4); // 4px por módulo
        }

        // 3) Renderizar PDF (1 archivo por orden)
        $order->load('tickets', 'tickets.ticketType');

        $relativePath = 'tickets/'.$order->uuid.'.pdf';
        if (!is_dir(storage_path('app/private/tickets'))) {
            mkdir(storage_path('app/private/tickets'), 0755, true);
        }

        $html = view('pdf.tickets', [
            'order'       => $order,
            'qrPlainById' => $qrPlainById, // por si lo querés en otro lado
            'qrHtmlById'  => $qrHtmlById,  // 👈 usamos este en la vista
        ])->render();

        $pdf = Pdf::loadHTML($html)->setPaper('a4');
        Storage::disk('private')->put($relativePath, $pdf->output());

        // 4) Enviar mail (en dev queda en log)
        Mail::to($order->email)->send(
            new \App\Mail\TicketsIssued($order, $relativePath)
        );
    }

    /**
     * Construye el QR como cuadrícula HTML (sin SVG/PNG).
     * DomPDF lo renderiza perfecto.
     */
    private function buildQrHtmlGrid(string $data, int $scale = 4): string
    {
        $qr = Encoder::encode($data, ErrorCorrectionLevel::M());
        $matrix = $qr->getMatrix();
        $size = $matrix->getWidth();

        $cell = 'display:inline-block;width:'.$scale.'px;height:'.$scale.'px;';
        $black = $cell.'background:#000;';
        $white = $cell.'background:#fff;';

        $html = '<div style="display:inline-block;background:#fff;padding:8px;border:1px solid #000;line-height:0;">';
        for ($y = 0; $y < $size; $y++) {
            $html .= '<div style="line-height:0;">';
            for ($x = 0; $x < $size; $x++) {
                // true = negro (módulo presente), false = blanco
                $html .= '<span style="'.($matrix->get($x, $y) ? $black : $white).'"></span>';
            }
            $html .= '</div>';
        }
        $html .= '</div>';

        return $html;
    }
}
