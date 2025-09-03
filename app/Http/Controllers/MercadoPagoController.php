<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use MercadoPago\MercadoPagoConfig;
use MercadoPago\Client\Preference\PreferenceClient;
use MercadoPago\Client\Payment\PaymentClient;
use MercadoPago\Exception\MPApiException;
use App\Models\Order;

class MercadoPagoController extends Controller
{
    public function pay(Order $order)
    {
        // Validar que la orden esté activa y no pagada
        if ($order->estado === 'pagado') {
            return redirect()->route('mercadopago.success', ['order' => $order->uuid]);
        }

        try {
            // Usar el servicio para crear la preferencia
            $mpGateway = app(\App\Services\Payments\MercadoPagoGateway::class);
            $preferenceData = $mpGateway->createPreference($order);

            // Guardar información relevante en la orden
            $order->payment_ref = $preferenceData['preference_id'] ?? null;
            $order->payment_provider = 'mercadopago';
            $order->save();

            return view('mercadopago.checkout', [
                'preference_id' => $preferenceData['preference_id'],
                'init_point'    => $preferenceData['init_point'],
                'public_key'    => config('services.mercadopago.public_key'),
            ]);
        } catch (\Exception $e) {
            \Log::error('Error al crear preferencia MercadoPago', [
                'order_id' => $order->id,
                'error' => $e->getMessage(),
            ]);
            return back()->withErrors('No se pudo iniciar el pago en MercadoPago. Intenta nuevamente o contacta soporte.');
        }
    }

    public function success(Order $order)
    {
        // Solo mostrar la vista, sin marcar como pagada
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

        $token = $request->query('token');
        $expected = config('mp_webhook_secret');

        if (!$token || $token !== $expected) {
            \Log::warning('Webhook MercadoPago rechazado por token inválido', ['token' => $token]);
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        $topic = $request->input('type') ?? $request->input('topic');
        $id = $request->input('data.id') ?? $request->input('id');

        if ($topic === 'payment' && $id) {
            try {
                MercadoPagoConfig::setAccessToken(config('services.mercadopago.access_token'));
                $client = new PaymentClient();
                $payment = $client->get($id);

                if ($payment && $payment->status === 'approved') {
                    $order = \App\Models\Order::where('payment_ref', $payment->order_id)
                        ->orWhere('payment_ref', $payment->id)
                        ->first();

                    if ($order && $order->estado !== 'pagado') {
                        $order->markAsPaid();
                        \App\Jobs\IssueTickets::dispatch($order)->onQueue('default');
                        \Log::info('Orden marcada como pagada por webhook', ['order' => $order->uuid]);
                    }
                }
            } catch (MPApiException $e) {
                \Log::error('Error API MercadoPago en webhook', [
                    'id' => $id,
                    'error' => $e->getApiResponse()->getContent(),
                ]);
                return response()->json(['error' => $e->getApiResponse()->getContent()], 500);
            } catch (\Exception $e) {
                \Log::error('Error procesando webhook MercadoPago', [
                    'id' => $id,
                    'error' => $e->getMessage(),
                ]);
                return response()->json(['error' => $e->getMessage()], 500);
            }
        }

        return response()->json(['received' => true]);
    }
}