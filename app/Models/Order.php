<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Order extends Model
{
    protected $fillable = [
        'uuid','organizer_id','event_id','email','phone','total','estado',
        'expires_at','payment_provider','payment_ref','metadata',
    ];

    protected $casts = [
        'expires_at' => 'datetime',
        'metadata'   => 'array',
    ];

    // orders.id  ← order_items.order_id
    public function items()
    {
        return $this->hasMany(\App\Models\OrderItem::class, 'order_id');
    }

    // orders.id → order_items.order_id → tickets.order_item_id
    public function tickets(): HasManyThrough
    {
        return $this->hasManyThrough(
            Ticket::class,     // modelo final
            OrderItem::class,  // modelo intermedio
            'order_id',        // FK en order_items (→ orders.id)
            'order_item_id',   // FK en tickets (→ order_items.id)
            'id',              // local key en orders
            'id'               // local key en order_items
        );
    }

    public function isPaid(): bool
    {
        return $this->estado === 'pagado';
    }

    public function markAsPaid(): void
    {
        if (!$this->isPaid()) {
            $this->forceFill(['estado' => 'pagado'])->save();
        }
    }
    
}
