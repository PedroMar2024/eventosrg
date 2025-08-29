<?php
namespace App\Services\Payments;

use App\Models\Order;

class FakePaymentGateway implements PaymentGatewayInterface {
    public function createPreference(Order $order): array {
        return ['init_point' => route('payments.fake', ['order' => $order->uuid])];
    }
    public function markAsPaid(Order $order): void {
        if ($order->estado !== 'pagado') {
            $order->update(['estado' => 'pagado']);
            // event(new \App\Events\OrderPaid($order));
        }
    }
}
