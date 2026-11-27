<?php

namespace App\Http\Controllers\Moodle;

use App\Http\Controllers\Controller;
use App\Models\Categoria;
use App\Models\TicketPrioridad;

class MoodleCatalogController extends Controller
{
    public function priorities()
    {
        $priorities = TicketPrioridad::where('activo', true)
            ->orderBy('peso_nivel')
            ->get()
            ->map(fn (TicketPrioridad $priority) => ['id' => $priority->codigo, 'name' => $priority->nombre]);

        return response()->json(['priorities' => $priorities]);
    }

    public function categories()
    {
        $categories = Categoria::where('activo', true)
            ->orderBy('nombre')
            ->get()
            ->map(fn (Categoria $category) => ['id' => (string) $category->id, 'name' => $category->nombre]);

        return response()->json(['categories' => $categories]);
    }
}
