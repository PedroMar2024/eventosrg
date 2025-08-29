<?php

namespace App\Http\Controllers;

use App\Models\Event;
use Illuminate\View\View;

class EventController extends Controller
{
    public function index(): View
    {
        $events = Event::where('estado', 'publicado')->latest('fecha_inicio')->get();
        return view('events.index', compact('events'));
    }

    public function show(string $slug): View
    {
        $event = Event::where('slug', $slug)->firstOrFail();
        $ticketTypes = $event->ticketTypes()->where('visible', true)->get();
        return view('events.show', compact('event', 'ticketTypes'));
    }
}
