<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use MercadoPago\SDK;
use MercadoPago\Preference;
use App\Models\Order;

class MercadoPagoController extends Controller
{
    public function pay(Order $order)
    {
        SDK::setAccessToken(config('services.mercadopago.access_token'));

        $preference = new Preference();

        // Construye items reales desde la orden
        $items = [];
        foreach ($order->items as $item) {
            $items[] = [
                "title"      => $item->ticketType->nombre ?? 'Entrada',
                "quantity"   => $item->cantidad,
                "unit_price" => (float)$item->precio_unit,
                "currency_id"=> "ARS",
            ];
        }
        $preference->items = $items;

        // URLs de retorno con UUID
        $preference->back_urls = [
            "success" => url("/payments/mercadopago/success/{$order->uuid}"),
            "failure" => url("/payments/mercadopago/failure/{$order->uuid}"),
            "pending" => url("/payments/mercadopago/pending/{$order->uuid}"),
        ];
        $preference->auto_return = "approved";

        // Webhook público (ngrok)
        $preference->notification_url = config('app.url') . '/payments/mercadopago/webhook';

        $preference->save();

        return view('mercadopago.checkout', [
            'preference_id' => $preference->id,
            'init_point'    => $preference->init_point,
            'public_key'    => config('services.mercadopago.public_key'),
        ]);
    }

    public function success(Order $order)
    {
        if ($order->estado !== 'pagado') {
            $order->markAsPaid();
            \App\Jobs\IssueTickets::dispatch($order)->onQueue('default');
        }

        return view('mercadopago.success', ['order' => $order]);
    }

    public function failure(Order $order)
    {
        return view('mercadopago.failure', ['order' => $order]);
    }

    public function pending(Order $order)
    {
        return view('mercadopago.pending', ['order' => $order]);
    }

    public function webhook(Request $request)
    {
        \Log::info('MercadoPago Webhook recibido', $request->all());

        // Procesa aquí el payment si se aprueba (debes adaptar según payload de MercadoPago)
        // Ejemplo: $order = Order::where('payment_ref', $request->input('data.id'))->first();
        // if ($order && $request->input('action') === 'payment.created' && $request->input('data.status') === 'approved') {
        //     $order->markAsPaid();
        //     \App\Jobs\IssueTickets::dispatch($order)->onQueue('default');
        // }

        return response()->json(['received' => true]);
    }
}