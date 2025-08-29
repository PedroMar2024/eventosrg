<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Event extends Model
{
    protected $fillable = [
        'organizer_id','nombre','slug','fecha_inicio','fecha_fin','venue','estado','aforo','metadata'
    ];
    protected $casts = ['metadata' => 'array', 'fecha_inicio'=>'datetime', 'fecha_fin'=>'datetime'];

    public function ticketTypes() { return $this->hasMany(TicketType::class); }
}
