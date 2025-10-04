<!doctype html>
<html>
<head><meta charset="utf-8"><title>{{ $event->nombre }}</title></head>
<body>
  <h1>{{ $event->nombre }}</h1>
  <p>{{ $event->venue }} — {{ $event->fecha_inicio->format('d/m/Y H:i') }}</p>

  <h2>Entradas</h2>

  @if ($errors->any())
    <div style="color:#b00020; margin-bottom:10px;">
      <ul style="margin:0; padding-left:18px;">
        @foreach ($errors->all() as $error)
          <li>{{ $error }}</li>
        @endforeach
      </ul>
    </div>
  @endif

  <form method="POST" action="{{ route('checkout.store') }}">
    @csrf
    <input type="hidden" name="event_id" value="{{ $event->id }}">

    <label>Email comprador*</label><br>
    <input name="email" type="email" value="{{ old('email') }}" required><br><br>

    <label>WhatsApp (opcional)</label><br>
    <input name="phone" type="text" value="{{ old('phone') }}"><br><br>

    @foreach($ticketTypes as $tt)
      @php
        $disponible = method_exists($tt, 'availableQty') ? $tt->availableQty() : $tt->cupo;
        $maxFront = min(5, $disponible);
        $saleOpen = method_exists($tt, 'isSaleOpen') ? $tt->isSaleOpen() : true;
      @endphp
      <div style="margin-bottom:10px;border:1px solid #ccc;padding:8px;">
        <strong>{{ $tt->nombre }}</strong> — ${{ number_format($tt->precio,0,',','.') }} <br>
        @if(!$saleOpen || $disponible <= 0)
          <span style="color:#b00020;font-weight:bold;">Agotado o no disponible</span>
        @else
          <small>Disponibles: {{ $disponible }} — Máximo {{ $maxFront }} por transacción</small><br>
          Cantidad:
          <input
            type="number"
            name="items[{{ $loop->index }}][cantidad]"
            min="0"
            max="{{ $maxFront }}"
            value="{{ old('items.'.$loop->index.'.cantidad', 0) }}"
          >
          <input type="hidden" name="items[{{ $loop->index }}][ticket_type_id]" value="{{ $tt->id }}">
        @endif
      </div>
    @endforeach

    <button type="submit">Pagar con MercadoPago</button>
  </form>

  <p><a href="{{ route('events.index') }}">← Volver</a></p>
</body>
</html>