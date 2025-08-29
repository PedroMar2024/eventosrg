<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\EventController;
use App\Http\Controllers\CheckoutController;
use App\Models\Order;
use App\Services\Payments\PaymentGatewayInterface;
use App\Jobs\IssueTickets;
use Illuminate\Support\Facades\Storage;
use App\Models\Ticket;



Route::get('/_debug/order/{uuid}', function (string $uuid) {
    $order = \App\Models\Order::with('items')->whereUuid($uuid)->first();

    return [
        'exists'         => (bool) $order,
        'order_uuid'     => $order?->uuid,
        'order_estado'   => $order?->estado,
        'items'          => $order?->items->map->only(['id','ticket_type_id','cantidad','subtotal']),
        'tickets_count'  => $order ? \App\Models\Ticket::whereIn('order_item_id', $order->items->pluck('id'))->count() : 0,
        // 👇 cambiamos a disk('private')
        'pdf_exists'     => $order ? Storage::disk('private')->exists('tickets/'.$order->uuid.'.pdf') : false,
        'pdf_path'       => $order ? Storage::disk('private')->path('tickets/'.$order->uuid.'.pdf') : null,
    ];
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


// Gracias
Route::get('/tickets/thankyou/{order}', function (string $uuid) {
    return view('thankyou', ['uuid' => $uuid]);
})->name('tickets.thankyou');

// Home simple
Route::get('/', fn() => redirect()->route('events.index'));
