<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use App\Models\Organizer;
use App\Models\Event;
use App\Models\TicketType;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $org = Organizer::firstOrCreate(
            ['slug' => 'demo-org'],
            ['name' => 'Demo Org', 'contact_email' => 'demo@org.test']
        );

        $event = Event::firstOrCreate(
            ['slug' => 'recital-rock-2025'],
            [
                'organizer_id' => $org->id,
                'nombre'       => 'Recital Rock 2025',
                'fecha_inicio' => now()->addDays(14),
                'fecha_fin'    => now()->addDays(14)->addHours(4),
                'venue'        => 'Estadio Central',
                'estado'       => 'publicado',
            ]
        );

        TicketType::firstOrCreate(
            ['event_id' => $event->id, 'nombre' => 'General'],
            ['precio' => 40000, 'cupo' => 500, 'max_por_pedido' => 6, 'visible' => true]
        );

        TicketType::firstOrCreate(
            ['event_id' => $event->id, 'nombre' => 'VIP'],
            ['precio' => 100000, 'cupo' => 50, 'max_por_pedido' => 4, 'visible' => true]
        );
    }
}
