<!doctype html>
<html>
<head><meta charset="utf-8"><title>{{ $event->nombre }}</title></head>
<body>
  <h1>{{ $event->nombre }}</h1>
  <p>{{ $event->venue }} — {{ $event->fecha_inicio->format('d/m/Y H:i') }}</p>

  <h2>Entradas</h2>
  <form method="POST" action="{{ route('checkout.store') }}">
    @csrf
    <input type="hidden" name="event_id" value="{{ $event->id }}">

    <label>Email comprador*</label><br>
    <input name="email" type="email" required><br><br>

    <label>WhatsApp (opcional)</label><br>
    <input name="phone" type="text"><br><br>

    @foreach($ticketTypes as $tt)
      <div style="margin-bottom:10px;border:1px solid #ccc;padding:8px;">
        <strong>{{ $tt->nombre }}</strong> — ${{ number_format($tt->precio,0,',','.') }} <br>
        Cantidad: <input type="number" name="items[{{ $loop->index }}][cantidad]" min="0" value="0">
        <input type="hidden" name="items[{{ $loop->index }}][ticket_type_id]" value="{{ $tt->id }}">
      </div>
    @endforeach

    <button type="submit">Pagar con MercadoPago</button>
  </form>

  <p><a href="{{ route('events.index') }}">← Volver</a></p>
</body>
</html>
