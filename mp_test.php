<?php
require __DIR__ . '/vendor/autoload.php';

use MercadoPago\SDK;

SDK::setAccessToken('DUMMY'); // Solo para probar si la clase existe

echo "SDK ok!";