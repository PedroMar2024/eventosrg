<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\DB;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Event;
use App\Models\TicketType;
use App\Services\Payments\PaymentGatewayInterface;
use Carbon\Carbon;

class CheckoutController extends Controller
{
    public function store(Request $request, PaymentGatewayInterface $gateway)
    {
        $validator = Validator::make($request->all(), [
            'event_id' => 'required|exists:events,id',
            'email'    => 'required|email',
            'phone'    => 'nullable|string',
            'items'    => 'required|array',
            'items.*.ticket_type_id' => 'required|exists:ticket_types,id',
            'items.*.cantidad'       => 'required|integer|min:0|max:5',
        ]);

        $event = $request->filled('event_id') ? Event::find($request->input('event_id')) : null;
        $fallbackRedirect = $event
            ? redirect()->route('events.show', ['slug' => $event->slug])
            : redirect()->route('events.index');

        if ($validator->fails()) {
            return $fallbackRedirect->withErrors($validator)->withInput();
        }

        $data = $validator->validated();
        $event = $event ?: Event::findOrFail($data['event_id']);

        // Filtrar items con cantidad > 0
        $items = collect($data['items'])
            ->map(fn ($r) => ['ticket_type_id' => (int)$r['ticket_type_id'], 'cantidad' => (int)($r['cantidad'] ?? 0)])
            ->filter(fn ($r) => $r['cantidad'] > 0)
            ->values();

        if ($items->isEmpty()) {
            return $fallbackRedirect
                ->withErrors(['items' => 'Debes seleccionar al menos 1 ticket'])
                ->withInput();
        }

        try {
            $order = DB::transaction(function () use ($items, $event, $data) {
                // Bloquea los ticket_types involucrados hasta que termine la transacción
                $ticketTypes = TicketType::whereIn('id', $items->pluck('ticket_type_id'))
                    ->lockForUpdate()->get()->keyBy('id');

                // Revalidar stock y condiciones bajo lock
                foreach ($items as $row) {
                    $tt = $ticketTypes[$row['ticket_type_id']];
                    if (!$tt->isSaleOpen()) {
                        throw ValidationException::withMessages([
                            'items' => "La venta para '{$tt->nombre}' no está disponible."
                        ]);
                    }
                    $available = $tt->availableQty();
                    if ($row['cantidad'] > $available) {
                        throw ValidationException::withMessages([
                            'items' => "Solo quedan {$available} disponibles para '{$tt->nombre}'."
                        ]);
                    }
                    if ($row['cantidad'] > 5) {
                        throw ValidationException::withMessages([
                            'items' => "Máximo permitido por tipo ({$tt->nombre}): 5"
                        ]);
                    }
                }

                // Crear la orden (con expires_at)
                $order = Order::create([
                    'uuid'             => (string) Str::uuid(),
                    'organizer_id'     => $event->organizer_id ?? null,
                    'event_id'         => $event->id,
                    'email'            => $data['email'],
                    'phone'            => $data['phone'] ?? null,
                    'total'            => 0,
                    'estado'           => 'pago_pendiente',
                    'expires_at'       => Carbon::now()->addMinutes(15),
                ]);

                $total = 0;
                foreach ($items as $row) {
                    $tt = $ticketTypes[$row['ticket_type_id']];
                    $qty = (int) $row['cantidad'];
                    $subtotal = $tt->precio * $qty;
                    $total += $subtotal;

                    OrderItem::create([
                        'order_id'       => $order->id,
                        'ticket_type_id' => $tt->id,
                        'cantidad'       => $qty,
                        'precio_unit'    => $tt->precio,
                        'subtotal'       => $subtotal,
                    ]);
                }
                $order->update(['total' => $total]);
                return $order;
            });
        } catch (ValidationException $e) {
            return $fallbackRedirect->withErrors($e->errors())->withInput();
        }

        // Iniciar pago fuera de la transacción
        $pref = $gateway->createPreference($order); // ['init_point' => url]
        return redirect($pref['init_point']);
    }
}