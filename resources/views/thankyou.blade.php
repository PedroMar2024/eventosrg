<!doctype html>
<html>
<head><meta charset="utf-8"><title>Gracias</title></head>
<body>
  <h1>¡Gracias por tu compra!</h1>
  <p>Orden: {{ $uuid }}</p>
  <p>En esta demo el pago fue simulado. Próximo paso: emisión de tickets y envío por email/WhatsApp.</p>
  <p><a href="{{ route('events.index') }}">Volver a eventos</a></p>
</body>
</html>
