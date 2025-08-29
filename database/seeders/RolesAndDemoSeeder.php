<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use App\Models\Organizer;
use App\Models\Event;
use App\Models\TicketType;

class RolesAndDemoSeeder extends Seeder
{
    public function run(): void
    {
        // Roles
        $super = Role::firstOrCreate(['name' => 'superadmin']);
        $owner = Role::firstOrCreate(['name' => 'organizer_owner']);
        $staff = Role::firstOrCreate(['name' => 'organizer_staff']);

        // Admin
        $admin = User::firstOrCreate(
            ['email' => 'admin@example.com'],
            ['name' => 'Admin', 'password' => Hash::make('password')]
        );
        $admin->assignRole($super);

        // Organizer demo
        $org = Organizer::firstOrCreate(
            ['slug' => 'demo-org'],
            ['name' => 'Demo Org', 'contact_email' => 'demo@org.test']
        );

        // Evento demo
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

        // Tipos de ticket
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
