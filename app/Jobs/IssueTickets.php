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
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter;
use Throwable;

class IssueTickets implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public Order $order;
    public int $tries = 3;
    public int $timeout = 120;

    public function __construct(Order $order)
    {
        $this->order = $order;
    }

    public function handle(): void
    {
        // Recarga la orden con items y tickets
        $order = $this->order->fresh(['items', 'tickets', 'tickets.ticketType']);

        if (!$order) {
            throw new \RuntimeException('Order no encontrada al ejecutar IssueTickets.');
        }

        Log::info("IssueTickets: inicio", ['order_id' => $order->id]);

        // NO duplicar tickets si ya existen
        if ($order->tickets()->exists()) {
            Log::info("IssueTickets: ya existían tickets, no duplico", ['order_id' => $order->id]);
            return;
        }

        $ticketCount = 0;
        foreach ($order->items as $item) {
            $cantidad = (int) $item->cantidad;
            for ($i = 0; $i < $cantidad; $i++) {
                Ticket::create([
                    'order_item_id'   => $item->id,
                    'uuid'            => (string) Str::uuid(),
                    'qr_token_hash'   => hash('sha256', (string) Str::uuid()),
                    'ticket_type_id'  => $item->ticket_type_id ?? $item->ticketType?->id,
                    'estado'          => 'emitido',
                ]);
                $ticketCount++;
            }
        }
        Log::info("IssueTickets: tickets creados", ['order_id' => $order->id, 'total' => $ticketCount]);

        // *** REFRESCA la orden para cargar los tickets con IDs ***
        $order = $order->fresh(['tickets', 'tickets.orderItem.ticketType.event']);

        // Genera los QR en base64 para cada ticket
        $qrBase64ById = [];
        foreach ($order->tickets as $ticket) {
            $qrCode = QrCode::create($ticket->qr_token_hash);
            $writer = new PngWriter();
            $result = $writer->write($qrCode);
            $qrBase64ById[$ticket->id] = base64_encode($result->getString());
        }

        // Render HTML para PDF
        $html = view('pdf.tickets', [
            'order'       => $order,
            'qrBase64ById' => $qrBase64ById,
        ])->render();

        Storage::disk('private')->put("tickets/{$order->uuid}.debug.html", $html);

        $pdf = Pdf::loadHTML($html)
            ->setPaper('a4')
            ->setOption('isHtml5ParserEnabled', true)
            ->setOption('isRemoteEnabled', true);

        $pdfBytes = $pdf->output();
        if (strlen($pdfBytes) < 1000) {
            throw new \RuntimeException("PDF demasiado chico: posible error de DomPDF o HTML.");
        }

        $relativePdf = "tickets/{$order->uuid}.pdf";
        Storage::disk('private')->put($relativePdf, $pdfBytes);

        Mail::to($order->email)->send(
            new \App\Mail\TicketsIssued($order, $relativePdf)
        );

        Log::info("IssueTickets: PDF generado y mail enviado", ['order_id' => $order->id]);
    }

    public function failed(?Throwable $exception): void
    {
        Log::error('IssueTickets FAILED', [
            'order_id' => $this->order->id ?? null,
            'error'    => $exception?->getMessage(),
        ]);
    }
}