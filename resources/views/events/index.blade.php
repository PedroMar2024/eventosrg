<!doctype html>
<html>
<head><meta charset="utf-8"><title>Eventos</title></head>
<body>
  <h1>Eventos</h1>
  <ul>
    @forelse($events as $ev)
      <li>
        <a href="{{ route('events.show', $ev->slug) }}">{{ $ev->nombre }}</a>
        — {{ $ev->fecha_inicio->format('d/m/Y H:i') }} — {{ $ev->venue }}
      </li>
    @empty
      <li>No hay eventos publicados</li>
    @endforelse
  </ul>
</body>
</html>
