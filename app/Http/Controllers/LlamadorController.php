<?php

namespace App\Http\Controllers;

use App\Models\Pedido;

class LlamadorController extends Controller
{
    public function index()
    {
        return view('llamador.index');
    }

    public function listos()
    {
        $pedidos = Pedido::where('estado', 'listo')
            ->whereNotNull('cliente_token')
            ->orderByDesc('llamado_en')
            ->take(10)
            ->get([
                'id',
                'numero_turno',
                'mesa_id',
                'llamado_en',
                'cliente_token'
            ]);

        return response()->json($pedidos);
    }
}
