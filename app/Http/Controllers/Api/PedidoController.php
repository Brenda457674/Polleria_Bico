<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\PedidoResource;
use App\Models\Pedido;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PedidoController extends Controller
{
    /** GET /api/pedidos?estado=pendiente&per_page=15  (Admin) */
    public function index(Request $request)
    {
        $query = Pedido::with(['detalles', 'mesa'])->latest('id');

        if (in_array($request->query('estado'), ['pendiente', 'preparando', 'listo', 'entregado', 'cancelado'], true)) {
            $query->where('estado', $request->query('estado'));
        }

        $porPagina = min(max((int) $request->query('per_page', 15), 1), 50);

        return PedidoResource::collection($query->paginate($porPagina)->withQueryString());
    }

    /** GET /api/pedidos/{id}  (Admin) */
    public function show(int $id)
    {
        $pedido = Pedido::with(['detalles', 'mesa'])->find($id);

        if (! $pedido) {
            return response()->json(['message' => 'Pedido no encontrado.'], 404);
        }

        return new PedidoResource($pedido);
    }

    /** GET /api/pedidos/rastreo/{token}  (Público: pedidos del cliente) */
    public function rastreo(string $token): JsonResponse
    {
        $pedidos = Pedido::with(['detalles', 'mesa'])
            ->where('cliente_token', $token)
            ->latest('id')
            ->take(15)
            ->get();

        if ($pedidos->isEmpty()) {
            return response()->json(['message' => 'No hay pedidos para ese token.'], 404);
        }

        return response()->json([
            'data' => PedidoResource::collection($pedidos),
        ]);
    }
}
