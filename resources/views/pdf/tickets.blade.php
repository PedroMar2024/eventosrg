<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <title>Entradas</title>
  <style>
    * { box-sizing: border-box; }
    body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #111; }
    .ticket { page-break-after: always; border: 1px solid #ddd; padding: 16px; margin-bottom: 12px; }
    .row { display: flex; gap: 16px; align-items: flex-start; }
    .col { flex: 1; }
    h2 { margin: 0 0 8px; }
    .muted { color: #666; font-size: 11px; }
    .sep { height: 1px; background: #eee; margin: 12px 0; }
  </style>
</head>
<body>

@php
  $eventoTitulo = isset($order->event) ? ($order->event->title ?? 'Evento') : 'Evento';
  $ordenUuid    = $order->uuid ?? '';
@endphp

@foreach($order->tickets as $ticket)
  <div class="ticket">
    <div class="row">
      <div class="col">
        <h2>{{ $eventoTitulo }}</h2>
        <div class="muted">Orden: {{ $ordenUuid }}</div>
        <div class="sep"></div>

        <p><strong>Ticket UUID:</strong> {{ $ticket->uuid }}</p>
        <p><strong>Estado:</strong> {{ $ticket->estado }}</p>
        @if(isset($ticket->ticketType))
          <p><strong>Tipo de entrada:</strong> {{ $ticket->ticketType->name ?? $ticket->ticket_type_id }}</p>
        @else
          <p><strong>Tipo de entrada:</strong> {{ $ticket->ticket_type_id ?? 'N/D' }}</p>
        @endif
      </div>

      <div>
        {{-- QR como cuadrícula HTML (sin SVG/PNG) --}}
        {!! $qrHtmlById[$ticket->id] ?? '' !!}
        <div class="muted" style="margin-top:6px;">Mostrá este código en la entrada</div>
      </div>
    </div>

    <div class="sep"></div>
    <p class="muted">No compartas este ticket. Si ya fue usado (validado), no será válido nuevamente.</p>
  </div>
@endforeach

</body>
</html>
