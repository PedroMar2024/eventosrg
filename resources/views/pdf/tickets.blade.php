<html>
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: Arial, sans-serif; }
        .ticket { border: 2px solid #333; padding: 18px; margin-bottom: 30px; width: 420px; }
        .titulo { font-size: 1.2em; font-weight: bold; margin-bottom: 8px; }
        .qr { text-align: center; margin-bottom: 12px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
        th, td { border: 1px solid #ccc; padding: 7px; }
        .qr-code-text {
    font-size: 0.8em;
    color: #888;
    word-break: break-all;
    max-width: 120px;
    margin: 0 auto;
    text-align: center;
}
    </style>
</head>
<body>
@foreach ($order->tickets as $ticket)
    @php
        $evento = $ticket->orderItem->ticketType->event ?? null;
        $tipo = $ticket->orderItem->ticketType ?? null;
        $comprador = $order->nombre ?? $order->email;
        $fecha = $evento ? \Carbon\Carbon::parse($evento->fecha)->format('d/m/Y H:i') : '';
    @endphp

    <div class="ticket">
        <div class="titulo">{{ $evento ? $evento->nombre : 'Evento' }}</div>
        <div class="qr">
            @if(!empty($qrBase64ById[$ticket->id]))
                <img src="data:image/png;base64,{{ $qrBase64ById[$ticket->id] }}" alt="QR" width="120" height="120"><br>
            @else
                <span style="color:red;font-size:11px;">QR no disponible</span>
            @endif
            <div class="qr-code-text">{{ $ticket->qr_token_hash }}</div>
        </div>
        <table>
            <tr>
                <th>Fecha</th>
                <td>{{ $fecha }}</td>
            </tr>
            <tr>
                <th>Lugar</th>
                <td>{{ $evento ? $evento->lugar : '---' }}</td>
            </tr>
            <tr>
                <th>Tipo de Ticket</th>
                <td>{{ $tipo ? $tipo->nombre : '---' }}</td>
            </tr>
            <tr>
                <th>Código Ticket</th>
                <td>{{ $ticket->uuid }}</td>
            </tr>
            <tr>
                <th>Estado</th>
                <td>{{ $ticket->estado }}</td>
            </tr>
            <tr>
                <th>Comprador</th>
                <td>{{ $comprador }}</td>
            </tr>
        </table>
    </div>
@endforeach
</body>
</html>