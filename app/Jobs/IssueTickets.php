<?php

namespace App\Jobs;

use App\Models\Order;
use App\Models\Ticket;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class IssueTickets implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /** @var \App\Models\Order */
    public Order $order;

    /** cuántas veces reintentar si falla */
    public int $tries = 3;

    /** timeout del job en segundos */
    public int $timeout = 120;

    public function __construct(Order $order)
    {
        // guarda la orden dentro de la "caja"
        $this->order = $order;
    }

    public function handle(): void
    {
        // recarga desde DB con las relaciones necesarias
        $order = $this->order->fresh(['items', 'tickets', 'tickets.ticketType']);

        if (!$order) {
            throw new \RuntimeException('Order no encontrada al ejecutar IssueTickets.');
        }

        Log::info("IssueTickets: start", ['order_id' => $order->id]);

        // si ya hay tickets, no generamos de nuevo
        if ($order->tickets()->exists()) {
            Log::info("IssueTickets: ya existían tickets, no duplico", ['order_id' => $order->id]);
            return;
        }

        // ===== crear tickets según items =====
        foreach ($order->items as $item) {
            $cantidad = (int) ($item->cantidad ?? $item->quantity ?? 0);

            for ($i = 0; $i < $cantidad; $i++) {
                Ticket::create([
                    'order_id'        => $order->id,
                    'ticket_type_id'  => $item->ticket_type_id ?? $item->ticketType?->id,
                    'uuid'            => (string) Str::uuid(),
                    'token_hash'      => hash('sha256', (string) Str::uuid()), // ajusta al nombre de tu columna si difiere
                ]);
            }
        }

        // refrescamos para traer los tickets recién creados
        $order->loadMissing(['tickets', 'tickets.ticketType']);

        // ===== render de la vista =====
        $qrPlainById = []; // llena si tu blade lo usa
        $qrHtmlById  = []; // llena si tu blade lo usa

        $html = view('pdf.tickets', [
            'order'       => $order,
            'qrPlainById' => $qrPlainById,
            'qrHtmlById'  => $qrHtmlById,
        ])->render();

        // ===================== DEBUG (planos con sufijo UUID) =====================
Storage::disk('private')->put("tickets/{$order->uuid}.debug.html", $html);

// Si ya usás Str::limit, asegurate de tener: use Illuminate\Support\Str;
Storage::disk('private')->put("tickets/{$order->uuid}.debug.txt", \Illuminate\Support\Str::limit($html, 2000, '...'));

// ===================== GENERAR PDF =====================
$pdf = \Barryvdh\DomPDF\Facade\Pdf::loadHTML($html)
    ->setPaper('a4')
    ->setOption('isHtml5ParserEnabled', true)
    ->setOption('isRemoteEnabled', true);

$pdfBytes = $pdf->output();
\Log::info('IssueTickets: PDF bytes', ['order_id' => $order->id, 'bytes' => strlen($pdfBytes)]);

// UMBRAL DE SANIDAD: si es muy chico, probablemente DomPDF falló
if (strlen($pdfBytes) < 1000) {
    throw new \RuntimeException("PDF demasiado chico: posible error de DomPDF o HTML.");
}

// ===================== GUARDAR PDF (PLANO, DONDE TU RUTA LO ESPERA) =====================
// 👉 ESTE ES EL PATH QUE USA TU web.php: 'tickets/{UUID}.pdf'
$relativePdf = "tickets/{$order->uuid}.pdf";
Storage::disk('private')->put($relativePdf, $pdfBytes);

// ===================== ENVIAR MAIL =====================
\Mail::to($order->email)->send(
    new \App\Mail\TicketsIssued($order, $relativePdf)
);
    }

    /**
     * si el job falla, deja huella clara en logs
     */
    public function failed(?Throwable $exception): void
    {
        Log::error('IssueTickets FAILED', [
            'order_id' => $this->order->id ?? null,
            'error'    => $exception?->getMessage(),
        ]);
    }
}
