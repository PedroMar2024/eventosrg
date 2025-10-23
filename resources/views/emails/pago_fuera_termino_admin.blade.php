@component('mail::message')
# Atención: Pago fuera de término sin stock

Una orden recibió un pago pero ya no hay stock suficiente.

**Orden:** {{ $order->uuid }}

**Email usuario:** {{ $order->email }}

Por favor, gestioná el reembolso en Mercado Pago.

@endcomponent