<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use MercadoPago\MercadoPagoConfig;
use MercadoPago\Client\Preference\PreferenceClient;
use MercadoPago\Client\Payment\PaymentClient;
use MercadoPago\Exception\MPApiException;
use App\Models\Order;
use Illuminate\Support\Facades\Mail;
use App\Mail\PagoFueraDeTerminoMail;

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
                'preference_id' => $preferenceData['preference_id'] ?? null,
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
    $expected = config('services.mercadopago.webhook_secret');

    if (!$token || $token !== $expected) {
        \Log::warning('Webhook MercadoPago rechazado por token inválido', ['token' => $token]);
        return response()->json(['error' => 'Unauthorized'], 401);
    }

    $topic = $request->input('type') ?? $request->input('topic');
    $id = $request->input('data.id') ?? $request->input('id');

    if ($topic === 'merchant_order') {
        \Log::info('Webhook merchant_order ignorado (200 OK rápido)', ['id' => $id]);
        return response()->json(['received' => true]);
    }

    if ($topic === 'payment' && $id) {
        try {
            \MercadoPago\MercadoPagoConfig::setAccessToken(config('services.mercadopago.access_token'));
            $client = new \MercadoPago\Client\Payment\PaymentClient();
            $payment = $client->get($id);

            $status = $payment->status ?? null;
            $paymentId = $payment->id ?? $id;
            $externalRef = $payment->external_reference ?? null;

            \Log::info('Webhook: payment recibido', [
                'id' => $paymentId,
                'status' => $status,
                'external_reference' => $externalRef,
            ]);

            if ($status === 'approved') {
                $order = \App\Models\Order::where('uuid', $externalRef)
                    ->orWhere('payment_ref', $paymentId)
                    ->first();

                \Log::info('Webhook: order encontrada', [
                    'order' => $order ? $order->uuid : 'no encontrada',
                    'estado' => $order ? $order->estado : 'n/a'
                ]);

                if ($order && !$order->isPaid()) {
                    // NUEVO: Validación de expiración y stock
                    if ($order->estado === 'pago_pendiente') {
                        $now = now();
                        if ($order->expires_at && $order->expires_at->isPast()) {
                            // Orden vencida, revisar stock antes de aceptar pago tardío
                            $hayStock = true;
                            foreach ($order->orderItems as $item) {
                                $tt = $item->ticketType;
                                if (!$tt || $tt->availableQty() < $item->cantidad) {
                                    $hayStock = false;
                                    break;
                                }
                            }
                            if (!$hayStock) {
                                $order->estado = 'falla_stock';
                                $order->save();
                                \Log::warning('Pago recibido fuera de término y SIN STOCK suficiente. Marcar para reembolso.', [
                                    'order_uuid' => $order->uuid,
                                    'payment_id' => $paymentId,
                                    'user_email' => $order->email,
                                ]);
                                // Enviar email al usuario
                                Mail::to($order->email)->send(new PagoFueraDeTerminoMail($order, 'usuario'));
                                // Enviar email al admin
                                $adminMail = config('mail.admin_email', 'admin@tudominio.com');
                                Mail::to($adminMail)->send(new PagoFueraDeTerminoMail($order, 'admin'));
                                return response()->json(['received' => true]);
                            }
                            // Si hay stock, dejamos pasar el pago (puede ser por liberación de stock reciente)
                        }
                    }
                    // Si no hay expiración o hay stock suficiente, marcamos como pagada
                    $order->markAsPaid();
                    \App\Jobs\IssueTickets::dispatch($order)->onQueue('default');
                    \Log::info('Orden marcada como pagada y job despachado', ['order' => $order->uuid]);
                } else {
                    \Log::warning('Orden ya estaba pagada o no encontrada', ['order' => $order ? $order->uuid : 'no encontrada']);
                }
            } else {
                \Log::warning('El pago no está aprobado', ['id' => $paymentId, 'status' => $status]);
            }
        } catch (\MercadoPago\Exception\MPApiException $e) {
            \Log::error('Error API MercadoPago en webhook', [
                'id' => $id,
                'status' => optional($e->getApiResponse())->getStatusCode(),
                'error' => optional($e->getApiResponse())->getContent(),
                'message' => $e->getMessage(),
            ]);
            return response()->json(['received' => true]);
        } catch (\Throwable $e) {
            \Log::error('Error procesando webhook MercadoPago', [
                'id' => $id,
                'error' => $e->getMessage(),
            ]);
            return response()->json(['received' => true]);
        }
    } else {
        \Log::warning('Webhook desconocido o sin id', ['topic' => $topic, 'id' => $id]);
    }

    return response()->json(['received' => true]);
}
}