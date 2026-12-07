<?php

namespace App\Http\Controllers;

use App\Models\Pedido;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class CocinaController extends Controller
{
    public function index(): View
    {
        $pedidos = $this->formatearPedidos($this->obtenerPedidosActivos());

        return view('cocina.index', compact('pedidos'));
    }

    public function pedidos(): JsonResponse
    {
        $pedidos = $this->formatearPedidos($this->obtenerPedidosActivos());

        return response()->json(['pedidos' => $pedidos]);
    }

    private function obtenerPedidosActivos(): Collection
    {
        return Pedido::with(['detalles', 'mesa'])
            ->whereIn('estado', [
                'pendiente',
                'preparando',
                'listo',
            ])
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();
    }

    private function formatearPedidos(Collection $pedidos): array
    {
        return $pedidos->map(fn (Pedido $pedido) => [
            'id' => (int) $pedido->id,
            'numero_turno' => (int) $pedido->numero_turno,
            'mesa_id' => $pedido->mesa_id ? (int) $pedido->mesa_id : null,
            'mesa_numero' => $pedido->mesa?->numero,
            'nombre_cliente' => $pedido->nombre_cliente,
            'estado' => $pedido->estado,
            'total' => (float) $pedido->total,
            'created_at' => $pedido->created_at?->toIso8601String(),
            'created_at_human' => $pedido->created_at?->format('H:i') ?? '--:--',
            'detalles' => $pedido->detalles->map(fn ($detalle) => [
                'nombre_producto' => $detalle->nombre_producto,
                'cantidad' => (int) $detalle->cantidad,
                'subtotal' => (float) $detalle->subtotal,
            ])->values()->all(),
        ])->values()->all();
    }
}
