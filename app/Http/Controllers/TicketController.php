<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Order;

class TicketController extends Controller
{
    public function show($uuid)
    {
        $order = Order::where('uuid', $uuid)->firstOrFail();
        $pdfPath = storage_path('app/private/tickets/' . $order->uuid . '.pdf');
        $pdfExists = file_exists($pdfPath);

        return view('tickets.show', compact('pdfExists', 'order'));
    }

    public function status($uuid)
    {
        $pdfPath = storage_path('app/private/tickets/' . $uuid . '.pdf');
        return response()->json(['pdfExists' => file_exists($pdfPath)]);
    }

    public function download($uuid)
    {
        $order = Order::where('uuid', $uuid)->firstOrFail();
        $pdfPath = storage_path('app/private/tickets/' . $order->uuid . '.pdf');

        if (file_exists($pdfPath)) {
            return response()->download($pdfPath, 'ticket.pdf');
        } else {
            abort(404, 'PDF no encontrado');
        }
    }
}