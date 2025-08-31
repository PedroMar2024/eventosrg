<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <title>Gracias</title>
  <style> body{font-family: sans-serif; padding: 24px;} a{font-size: 16px;} .note{color:#666;} </style>
</head>
<body>
  <h1>¡Gracias por tu compra!</h1>

  {{-- Link directo a descargar el PDF de esta orden --}}
  <p>
    <a href="{{ route('tickets.download', ['order' => $uuid]) }}">
      Descargar tus entradas (PDF)
    </a>
  </p>

  {{-- Nota útil si estás usando colas: puede tardar 1-2s en generarse --}}
  <p class="note">
    Si acabás de pagar y el PDF no se abre, esperá un momento y volvé a intentar:
    el sistema está emitiendo tus tickets en segundo plano.
  </p>
</body>
</html>
