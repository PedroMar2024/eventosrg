<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\MercadoPagoController;

Route::post('/payments/mercadopago/webhook', [MercadoPagoController::class, 'webhook']);
Route::get('/webhook-test', function () {
    return response()->json(['ok' => true, 'msg' => 'api.php SÍ se está cargando']);
});