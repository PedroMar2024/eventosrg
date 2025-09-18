<!doctype html>
<html>
  <body style="font-family: Arial, sans-serif;">
    <h1>¡Gracias por tu compra!</h1>
    <p>Orden: <strong>{{ $order->uuid ?? '' }}</strong></p>
    <p>Adjuntamos tus entradas en PDF. Podés presentarlas desde el celular o impresas.</p>
    <p>
      También podés descargar tus entradas desde este enlace:<br>
      <a href="{{ $downloadUrl ?? '#' }}" target="_blank">Descargar PDF</a>
    </p>
    <p>Ante cualquier consulta, respondé a este correo.</p>
    <hr>
    <small>Este es un mensaje automático de {{ config('app.name') }}.</small>
  </body>
</html>