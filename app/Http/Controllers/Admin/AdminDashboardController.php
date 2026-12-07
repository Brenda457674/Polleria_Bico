<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Categoria;
use App\Models\Mesa;
use App\Models\Pedido;
use App\Models\PedidoDetalle;
use App\Models\Producto;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    public function index(): View
    {
        $hoyInicio = now()->startOfDay();
        $pedidosValidos = Pedido::where('estado', '!=', 'cancelado');

        $ventasHoy = (float) (clone $pedidosValidos)->where('created_at', '>=', $hoyInicio)->sum('total');
        $ventasTotales = (float) (clone $pedidosValidos)->sum('total');
        $pedidosHoy = (clone $pedidosValidos)->where('created_at', '>=', $hoyInicio)->count();
        $totalPedidosValidos = (clone $pedidosValidos)->count();

        $resumen = [
            'ventas_hoy' => $ventasHoy,
            'ventas_totales' => $ventasTotales,
            'pedidos_hoy' => $pedidosHoy,
            'pedidos_totales' => Pedido::count(),
            'ticket_promedio' => $totalPedidosValidos > 0 ? ($ventasTotales / $totalPedidosValidos) : 0,
            'pedidos_activos' => Pedido::whereIn('estado', ['pendiente', 'preparando', 'listo'])->count(),
            'productos_disponibles' => Producto::where('disponible', true)->count(),
            'productos_totales' => Producto::count(),
            'categorias_activas' => Categoria::where('activo', true)->count(),
            'categorias_totales' => Categoria::count(),
            'mesas_activas' => Mesa::where('activa', true)->count(),
            'mesas_totales' => Mesa::count(),
            'usuarios_activos' => User::where('activo', true)->count(),
        ];

        $porEstado = [
            'pendiente' => Pedido::where('estado', 'pendiente')->count(),
            'preparando' => Pedido::where('estado', 'preparando')->count(),
            'listo' => Pedido::where('estado', 'listo')->count(),
            'entregado' => Pedido::where('estado', 'entregado')->count(),
            'cancelado' => Pedido::where('estado', 'cancelado')->count(),
        ];

        // Serie de últimos 7 días (portable entre MySQL/MariaDB y SQLite)
        $inicio7Dias = now()->subDays(6)->startOfDay();
        $pedidosRecientes7 = Pedido::where('estado', '!=', 'cancelado')
            ->where('created_at', '>=', $inicio7Dias)
            ->get(['total', 'created_at'])
            ->groupBy(fn (Pedido $p) => $p->created_at?->format('Y-m-d') ?? '');

        $ventasUltimos7Dias = [];
        for ($i = 6; $i >= 0; $i--) {
            $fecha = Carbon::now()->subDays($i);
            $clave = $fecha->format('Y-m-d');
            $grupo = $pedidosRecientes7->get($clave, collect());
            $ventasUltimos7Dias[] = [
                'fecha' => $fecha->format('d/m'),
                'pedidos' => $grupo->count(),
                'total' => round((float) $grupo->sum('total'), 2),
            ];
        }

        $topProductos = PedidoDetalle::select(
            'nombre_producto',
            DB::raw('SUM(cantidad) as unidades_vendidas'),
            DB::raw('SUM(subtotal) as ingresos')
        )
            ->whereHas('pedido', fn ($q) => $q->where('estado', '!=', 'cancelado'))
            ->groupBy('nombre_producto')
            ->orderByDesc('unidades_vendidas')
            ->take(5)
            ->get();

        $ultimosPedidos = Pedido::with('mesa')
            ->latest('id')
            ->take(6)
            ->get();

        return view('admin.dashboard', compact(
            'resumen',
            'porEstado',
            'ventasUltimos7Dias',
            'topProductos',
            'ultimosPedidos'
        ));
    }
}
