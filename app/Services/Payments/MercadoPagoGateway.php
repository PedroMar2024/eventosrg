<?php
namespace App\Services\Payments;

use App\Models\Order;

class MercadoPagoGateway implements PaymentGatewayInterface
{
    public function createPreference(Order $order): array
    {
        \MercadoPago\SDK::setAccessToken(config('services.mercadopago.access_token'));

        $preference = new \MercadoPago\Preference();

        // Armar los items desde la orden
        $items = [];
        foreach ($order->tickets as $ticket) {
            $items[] = [
                'title'    => $ticket->name,
                'quantity' => $ticket->pivot->cantidad,
                'unit_price' => (float) $ticket->price,
                'currency_id' => 'ARS',
            ];
        }
        $preference->items = $items;

        // URLs dinámicas desde .env
        $baseUrl = config('app.url');
        $preference->back_urls = [
            'success' => $baseUrl . '/payments/mercadopago/success/' . $order->uuid,
            'failure' => $baseUrl . '/payments/mercadopago/failure/' . $order->uuid,
            'pending' => $baseUrl . '/payments/mercadopago/pending/' . $order->uuid,
        ];
        $preference->notification_url = config('app.url') . '/payments/mercadopago/webhook?token=' . config('mp_webhook_secret');

        // Opcional: auto return
        $preference->auto_return = 'approved';
        $preference->external_reference = $order->uuid;

        try {
            $preference->save();

            return [
                'preference_id' => $preference->id,
                'init_point'    => $preference->init_point,
            ];
        } catch (\Exception $e) {
            \Log::error('Error creando preferencia MercadoPago', [
                'order_id' => $order->id,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }
    public function markAsPaid(Order $order): void
{
    if (!$order->isPaid()) {
        $order->markAsPaid();
        event(new \App\Events\OrderPaid($order));
    }
}
}