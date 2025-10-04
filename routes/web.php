<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\EventController;
use App\Http\Controllers\CheckoutController;
use App\Models\Order;
use App\Services\Payments\PaymentGatewayInterface;
use App\Jobs\IssueTickets;
use Illuminate\Support\Facades\Storage;
use App\Models\Ticket;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\TicketController;
use App\Http\Controllers\MercadoPagoController;


// 1) Muestra la config REAL que ve la app (para detectar cache viejo)
Route::get('/_diag/config', function () {
    return response()->json([
        'env' => [
            'APP_ENV'         => config('app.env'),
            'QUEUE_CONNECTION'=> config('queue.default'),
        ],
        'mail' => [
            'mailer'          => config('mail.default'),
            'host'            => config('mail.mailers.'.config('mail.default').'.host'),
            'port'            => config('mail.mailers.'.config('mail.default').'.port'),
            'username'        => config('mail.mailers.'.config('mail.default').'.username'),
            'from'            => config('mail.from'),
        ],
        'horizon_queue'      => config('horizon.defaults.supervisor-1.queue') ?? null,
    ]);
});

// 2) Ejecuta el JOB AHORA MISMO (sin cola, sin Horizon) y te dice si generó PDF


// Fallback si alguien entra por GET a /checkout (evita 405)
Route::get('/checkout', fn() => redirect()->route('events.index'));


Route::get('/_diag/issue/{uuid}', function (string $uuid) {
    $order = Order::whereUuid($uuid)->firstOrFail();

    try {
        // corre el operario en el acto (no usa cola)
        IssueTickets::dispatchSync($order);

        $relative = 'tickets/'.$order->uuid.'.pdf';
        return response()->json([
            'ok'           => true,
            'order'        => $order->uuid,
            'tickets'      => $order->tickets()->count(),
            'pdf_relative' => $relative,
            'pdf_exists'   => Storage::disk('private')->exists($relative),
        ]);
    } catch (\Throwable $e) {
        \Log::error('DIAG IssueTickets exploded', ['order'=>$order->uuid, 'e'=>$e]);
        return response()->json(['ok'=>false, 'error'=>$e->getMessage()], 500);
    }
});

// 3) Envía SOLO el mail con el PDF ya generado (sin job) y te cuenta cómo le fue
use App\Mail\TicketsIssued;
Route::get('/_diag/mail/{uuid}', function (string $uuid) {
    $order = Order::whereUuid($uuid)->withCount('tickets')->firstOrFail();
    $relative = 'tickets/'.$order->uuid.'.pdf';

    $exists = Storage::disk('private')->exists($relative);
    try {
        Mail::to($order->email)->send(new TicketsIssued($order, $relative));
        return response()->json([
            'ok'          => true,
            'order'       => $order->uuid,
            'to'          => $order->email,
            'pdf_exists'  => $exists,
            'note'        => 'send() retornó OK; si no llegó, mirar logs MessageSent/Failed',
        ]);
    } catch (\Throwable $e) {
        \Log::error('DIAG mail send failed', ['order'=>$order->uuid, 'e'=>$e]);
        return response()->json([
            'ok'         => false,
            'order'      => $order->uuid,
            'to'         => $order->email,
            'pdf_exists' => $exists,
            'error'      => $e->getMessage(),
        ], 500);
    }
});

Route::get('/_debug/issue/{uuid}', function (string $uuid) {
    $order = Order::whereUuid($uuid)->firstOrFail();

    try {
        // Ejecuta el operario en el acto (sin colas)
        IssueTickets::dispatchSync($order);       // ✅ bien: le pasás el MODELO Order


        return [
            'ok' => true,
            'tickets_count' => $order->tickets()->count(),
            'pdf_exists' => file_exists(storage_path("app/private/tickets/{$order->uuid}.pdf")),
            'pdf_path' => storage_path("app/private/tickets/{$order->uuid}.pdf"),
        ];
    } catch (\Throwable $e) {
        \Log::error('IssueTickets exploded', ['order'=>$order->uuid, 'e'=>$e]);
        return response(['ok'=>false, 'error'=>$e->getMessage()], 500);
    }
});


Route::get('/tickets/download/{order:uuid}', function (Order $order) {
    $rel = 'tickets/'.$order->uuid.'.pdf';
    abort_unless(Storage::disk('private')->exists($rel), 404, 'PDF no encontrado');
    return response()->file(Storage::disk('private')->path($rel));
})->name('tickets.download');

// Listado y detalle de eventos
Route::get('/events', [EventController::class, 'index'])->name('events.index');
Route::get('/events/{slug}', [EventController::class, 'show'])->name('events.show');

// Checkout mínimo (invitado)
Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');



// Pago simulado (marca la orden como pagada y redirige a "gracias")


Route::get('/payments/fake/{order:uuid}', function (Order $order, PaymentGatewayInterface $pg) {
    $pg->markAsPaid($order);

    // ANTES: IssueTickets::dispatchSync($order);
    IssueTickets::dispatch($order)->onQueue('default');  // 👉 ahora va a la cola

    return redirect()->route('tickets.thankyou', ['order' => $order->uuid]);
})->name('payments.fake');

// Vista intermedia para estado del ticket
Route::get('/tickets/{uuid}/show', [TicketController::class, 'show'])->name('tickets.show');

// Ruta para verificar si el PDF ya está generado (usada por JS)
Route::get('/tickets/status/{uuid}', [TicketController::class, 'status'])->name('tickets.status');

// Ruta para descargar el PDF cuando ya está disponible
Route::get('/tickets/download/{uuid}', [TicketController::class, 'download'])->name('tickets.download');


// Iniciar pago (link que usás en tu app)
Route::get('/payments/mercadopago/{order:uuid}', [MercadoPagoController::class, 'pay'])->name('mercadopago.pay');

// Back URLs (las que MercadoPago usa para redirigir al usuario)
Route::get('/payments/mercadopago/success/{order:uuid}', [MercadoPagoController::class, 'success'])->name('mercadopago.success');
Route::get('/payments/mercadopago/failure/{order:uuid}', [MercadoPagoController::class, 'failure'])->name('mercadopago.failure');
Route::get('/payments/mercadopago/pending/{order:uuid}', [MercadoPagoController::class, 'pending'])->name('mercadopago.pending');

// Gracias
Route::get('/tickets/thankyou/{order}', function (string $uuid) {
    return view('thankyou', ['uuid' => $uuid]);
})->name('tickets.thankyou');




// Home simple
Route::get('/', fn() => redirect()->route('events.index'));

Route::get('/_diag/webhook', function() {
    return [
        'env' => env('MP_WEBHOOK_SECRET'),
        'config' => config('services.mercadopago.webhook_secret')
    ];
});

