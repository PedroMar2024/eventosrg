<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class TicketType extends Model
{
    protected $fillable = [
        'event_id','nombre','precio','cupo','max_por_pedido','visible','rules',
        'venta_desde','venta_hasta','estado',
    ];

    protected $casts = [
        'rules' => 'array',
        'visible' => 'boolean',
        'estado' => 'boolean',
        'venta_desde' => 'datetime',
        'venta_hasta' => 'datetime',
    ];

    public function event() { return $this->belongsTo(Event::class); }

    // Entradas vendidas (pagadas)
    public function soldPaidQty(): int
    {
        return (int) DB::table('order_items as oi')
            ->join('orders as o', 'o.id', '=', 'oi.order_id')
            ->where('oi.ticket_type_id', $this->id)
            ->where('o.estado', 'pagado')
            ->sum('oi.cantidad');
    }

    // Entradas reservadas (pagos pendientes NO expirados)
    public function reservedPendingQty(): int
    {
        return (int) DB::table('order_items as oi')
            ->join('orders as o', 'o.id', '=', 'oi.order_id')
            ->where('oi.ticket_type_id', $this->id)
            ->where('o.estado', 'pago_pendiente')
            ->whereNotNull('o.expires_at')
            ->where('o.expires_at', '>', Carbon::now())
            ->sum('oi.cantidad');
    }

    // Entradas disponibles para venta (no negativo)
    public function availableQty(): int
    {
        $sold = $this->soldPaidQty();
        $reserved = $this->reservedPendingQty();
        $available = (int) $this->cupo - $sold - $reserved;
        return max(0, $available);
    }

    // ¿Está agotado este tipo?
    public function isSoldOut(): bool
    {
        return $this->availableQty() <= 0;
    }

    // ¿Está habilitada la venta para este tipo AHORA?
    public function isSaleOpen(): bool
    {
        if (!$this->visible || !$this->estado) return false;

        $event = $this->relationLoaded('event') ? $this->event : $this->event()->first();
        if (!$event) return false;

        // Estado de venta manualmente cortado o evento finalizado
        if (property_exists($event, 'estado_venta') && $event->estado_venta === false) return false;

        $now = Carbon::now($event->timezone ?: config('app.timezone'));
        if (!empty($event->fecha_fin) && $now->greaterThan($event->fecha_fin)) return false;

        // Ventana de venta por tipo
        if ($this->venta_desde && $now->lt($this->venta_desde)) return false;
        if ($this->venta_hasta && $now->gt($this->venta_hasta)) return false;

        // Sin stock
        if ($this->isSoldOut()) return false;

        return true;
    }

    // Scope: sólo los tipos de entrada que se pueden vender ahora
    public function scopeConDisponibilidad($query)
    {
        return $query->where('visible', true)
            ->where('estado', true)
            ->whereRaw('cupo > 0');
    }
}