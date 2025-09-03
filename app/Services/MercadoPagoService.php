<?php

namespace App\Services;

use MercadoPago\Client\Payment\PaymentClient;
use MercadoPago\Exception\MPApiException;
use MercadoPago\SDK;

class MercadoPagoService
{
    public function crearPago(array $data)
    {
        $client = new PaymentClient();

        try {
            return $client->create($data);
        } catch (MPApiException $e) {
            // Manejo de error de la API
            throw $e;
        } catch (\Exception $e) {
            // Manejo de error general
            throw $e;
        }
    }
}