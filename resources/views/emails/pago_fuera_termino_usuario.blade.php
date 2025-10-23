@component('mail::message')
# Lamentablemente tu pago llegó fuera de término

Hola,

Tu pago fue recibido cuando las entradas ya no estaban disponibles. No podremos asignarte tus tickets.

Iniciaremos el reembolso a la brevedad. Si tenés dudas, respondé este correo.

**Orden:** {{ $order->uuid }}

Gracias por tu comprensión.

@endcomponent