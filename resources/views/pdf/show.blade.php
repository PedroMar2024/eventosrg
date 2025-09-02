<h2>Tu ticket</h2>
<div id="ticket-status">
    @if($pdfExists)
    <a href="{{ route('tickets.download', ['uuid' => $order->uuid]) }}" class="btn btn-primary">
    Descargar ticket PDF
</a>
            Descargar ticket PDF
        </a>
    @else
        <div id="generando-ticket">
            <p>
                <span id="spinner" style="font-size:2em;">⏳</span>
                Generando tu ticket, por favor espera unos segundos...
            </p>
            <button id="reintentar" onclick="verificarPDF()">Reintentar ahora</button>
        </div>
    @endif
</div>

@if(!$pdfExists)
<script>
    const statusUrl = '{{ route("tickets.status", ["uuid" => $order->uuid]) }}';

    function verificarPDF() {
        fetch(statusUrl)
            .then(resp => resp.json())
            .then(data => {
                if(data.pdfExists){
                    location.reload();
                } else {
                    document.getElementById('spinner').textContent = '⏳';
                    alert('El ticket sigue generándose. Por favor espera unos segundos más.');
                }
            })
            .catch(() => {
                alert('Error de conexión. Intenta más tarde.');
            });
    }

    setInterval(verificarPDF, 5000);
</script>
@endif