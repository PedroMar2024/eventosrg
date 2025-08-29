<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Str;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Event;
use App\Models\TicketType;
use App\Services\Payments\PaymentGatewayInterface;

class CheckoutController extends Controller
{
    public function store(Request $request, PaymentGatewayInterface $gateway)
    {
        // Validación mínima
        $data = $request->validate([
            'event_id' => 'required|exists:events,id',
            'email'    => 'required|email',
            'phone'    => 'nullable|string',
            'items'    => 'required|array|min:1', // ['ticket_type_id' => qty]
            'items.*.ticket_type_id' => 'required|exists:ticket_types,id',
            'items.*.cantidad'       => 'required|integer|min:1',
        ]);

        $event = Event::findOrFail($data['event_id']);

        // Crear orden
        $order = Order::create([
            'uuid'             => (string) Str::uuid(),
            'organizer_id'     => $event->organizer_id ?? null,
            'event_id'         => $event->id,
            'email'            => $data['email'],
            'phone'            => $data['phone'] ?? null,
            'total'            => 0,
            'estado'           => 'pago_pendiente',
        ]);

        $total = 0;
        foreach ($data['items'] as $row) {
            $tt = TicketType::findOrFail($row['ticket_type_id']);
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

        // Iniciar "pago"
        $pref = $gateway->createPreference($order); // devuelve ['init_point' => url]
        return redirect($pref['init_point']);
    }
}
