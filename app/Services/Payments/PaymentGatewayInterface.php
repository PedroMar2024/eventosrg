<?php
namespace App\Services\Payments;

use App\Models\Order;

interface PaymentGatewayInterface {
    public function createPreference(Order $order): array;
    public function markAsPaid(Order $order): void;
}
