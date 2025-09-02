<?php
namespace App\Services\Payments;

use App\Models\Order;
use MercadoPago\SDK;
use MercadoPago\Preference;
use MercadoPago\Item;



class MercadoPagoGateway implements PaymentGatewayInterface
{
    public function createPreference(Order $order): array
    {
        // Inicializa el SDK con la clave secreta
        SDK::setAccessToken(config('services.mercadopago.access_token'));

        $preference = new Preference();

        // Construye los items desde la orden
        $items = [];
        foreach ($order->items as $item) {
            $mpItem = new Item();
            $mpItem->title = $item->ticketType->nombre ?? 'Entrada';
            $mpItem->quantity = $item->cantidad;
            $mpItem->unit_price = (float)$item->precio_unit;
            $mpItem->currency_id = "ARS";
            $items[] = $mpItem;
        }
        $preference->items = $items;

        $preference->back_urls = [
            "success" => url("/payments/mercadopago/success/{$order->uuid}"),
            "failure" => url("/payments/mercadopago/failure/{$order->uuid}"),
            "pending" => url("/payments/mercadopago/pending/{$order->uuid}"),
        ];
        $preference->auto_return = "approved";

        // Webhook público (ngrok)
        $preference->notification_url = config('app.url') . '/payments/mercadopago/webhook';

        $preference->save();

        // Opcional: guarda el ID de preferencia como referencia de pago
        $order->payment_ref = $preference->id;
        $order->payment_provider = 'mercadopago';
        $order->save();

        return [
            'init_point' => $preference->init_point,
            'preference_id' => $preference->id,
        ];
    }

    public function markAsPaid(Order $order): void
    {
        // Marca la orden como pagada y dispara eventos si corresponde
        if (!$order->isPaid()) {
            $order->markAsPaid();
            event(new \App\Events\OrderPaid($order));
        }
    }
}