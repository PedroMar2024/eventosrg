<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TicketType extends Model
{
    protected $fillable = ['event_id','nombre','precio','cupo','max_por_pedido','visible','rules'];
    protected $casts = ['rules' => 'array', 'visible' => 'boolean'];

    public function event() { return $this->belongsTo(Event::class); }
}
