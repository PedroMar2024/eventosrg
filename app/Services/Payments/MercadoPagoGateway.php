<?php
namespace App\Services\Payments;

use App\Models\Order;
use MercadoPago\MercadoPagoConfig;
use MercadoPago\Client\Preference\PreferenceClient;
use MercadoPago\Exception\MPApiException;

class MercadoPagoGateway implements PaymentGatewayInterface
{
    public function createPreference(Order $order): array
{
    MercadoPagoConfig::setAccessToken(config('services.mercadopago.access_token'));

    $items = [];
    foreach ($order->items as $item) {
        $ticketType = $item->ticketType;
        $items[] = [
            'title'    => $ticketType->nombre,
            'quantity' => (int)$item->cantidad,
            'unit_price' => (float)$item->precio_unit,
            'currency_id' => 'ARS',
        ];
    }
    if (empty($items)) {
        \Log::error('No se puede crear preferencia MercadoPago: la orden no tiene ítems', [
            'order_id' => $order->id,
            'order_uuid' => $order->uuid,
        ]);
        throw new \Exception('La orden no tiene ítems para pagar');
    }
    $baseUrl = config('app.url');
    $request = [
        'items' => $items,
        'back_urls' => [
            'success' => $baseUrl . '/payments/mercadopago/success/' . $order->uuid,
            'failure' => $baseUrl . '/payments/mercadopago/failure/' . $order->uuid,
            'pending' => $baseUrl . '/payments/mercadopago/pending/' . $order->uuid,
        ],
        
        'notification_url' => $baseUrl . '/api/payments/mercadopago/webhook?token=' . config('services.mercadopago.webhook_secret'),
        'auto_return' => 'approved',
        'external_reference' => $order->uuid,
    ];
    \Log::info('Creando preferencia MercadoPago', [
        'order_id' => $order->id,
        'token' => config('services.mercadopago.access_token'),
        'request' => $request,
    ]);
    $client = new PreferenceClient();
    try {
        $preference = $client->create($request);

        return [
            'preference_id' => $preference->id,
            'init_point'    => $preference->init_point,
        ];
    } catch (MPApiException $e) {
        \Log::error('MercadoPago API error', [
            'status' => $e->getApiResponse()->getStatusCode(),
            'response' => $e->getApiResponse()->getContent(),
            'order_id' => $order->id,
            'request' => $request,
        ]);
        throw $e;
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