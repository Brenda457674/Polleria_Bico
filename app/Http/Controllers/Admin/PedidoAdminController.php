<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Mesa;
use App\Models\Pedido;
use App\Services\PedidoEstadoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PedidoAdminController extends Controller
{
    public function index(Request $request): View
    {
        $query = Pedido::with(['mesa', 'detalles'])->latest('id');

        if ($request->filled('estado') && $request->query('estado') !== 'todos') {
            $query->where('estado', $request->query('estado'));
        }

        if ($request->filled('mesa_id')) {
            $query->where('mesa_id', (int) $request->query('mesa_id'));
        }

        if ($request->filled('fecha_desde')) {
            $query->whereDate('created_at', '>=', $request->query('fecha_desde'));
        }

        if ($request->filled('fecha_hasta')) {
            $query->whereDate('created_at', '<=', $request->query('fecha_hasta'));
        }

        if ($request->filled('buscar')) {
            $buscar = trim((string) $request->query('buscar'));
            $query->where(function ($q) use ($buscar) {
                $q->where('nombre_cliente', 'like', "%{$buscar}%");
                if (is_numeric(ltrim($buscar, '#0'))) {
                    $q->orWhere('numero_turno', (int) ltrim($buscar, '#0'));
                }
            });
        }

        $totalFiltrado = (clone $query)->where('estado', '!=', 'cancelado')->sum('total');
        $pedidos = $query->paginate(15)->withQueryString();
        $mesas = Mesa::orderBy('numero')->get();

        return view('admin.pedidos.index', compact('pedidos', 'mesas', 'totalFiltrado'));
    }

    public function show(Pedido $pedido): View
    {
        $pedido->load(['mesa', 'detalles.producto']);

        return view('admin.pedidos.show', compact('pedido'));
    }

    public function cambiarEstado(Request $request, Pedido $pedido, PedidoEstadoService $estadoService): RedirectResponse
    {
        $data = $request->validate([
            'estado' => ['required', 'in:pendiente,preparando,listo,entregado,cancelado'],
        ]);

        $cambiado = $estadoService->actualizarEstado($pedido, $data['estado']);

        return back()->with(
            'mensaje',
            $cambiado
                ? __('bico.admin.orders.msg_status_updated', [
                    'turn' => $pedido->numero_turno,
                    'status' => __('bico.statuses.' . $data['estado']),
                ])
                : __('bico.admin.orders.msg_already_status')
        );
    }
}
