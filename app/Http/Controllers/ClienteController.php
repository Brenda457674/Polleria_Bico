<?php

namespace App\Http\Controllers;

use App\Models\Categoria;
use App\Models\Mesa;
use App\Models\Pedido;
use App\Models\Producto;
use App\Support\ClienteToken;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;

class ClienteController extends Controller
{
    public function index(Request $request): Response|RedirectResponse
    {
        if ($request->filled('mesa')) {
            return redirect()->route('cliente.mesa', [
                'codigo_qr' => trim((string) $request->query('mesa')),
            ]);
        }

        if ($request->boolean('cambiar_mesa')) {
            $request->session()->forget(['mesa_qr_id', 'mesa_qr_numero', 'mesa_qr_codigo']);

            return redirect()->route('cliente.index');
        }

        $mesaBloqueada = null;
        if ($request->session()->has('mesa_qr_id')) {
            $mesaBloqueada = Mesa::where('id', $request->session()->get('mesa_qr_id'))
                ->where('activa', true)
                ->first();

            if (! $mesaBloqueada) {
                $request->session()->forget(['mesa_qr_id', 'mesa_qr_numero', 'mesa_qr_codigo']);
            }
        }

        return $this->renderMenu($request, $mesaBloqueada);
    }

    public function mesa(Request $request, string $codigo_qr): Response|RedirectResponse
    {
        $mesa = Mesa::where('codigo_qr', trim($codigo_qr))
            ->where('activa', true)
            ->first();

        if (! $mesa) {
            $request->session()->forget(['mesa_qr_id', 'mesa_qr_numero', 'mesa_qr_codigo']);

            return redirect()
                ->route('cliente.index')
                ->withErrors(['mesa' => __('bico.client.qr_invalid')]);
        }

        $request->session()->put([
            'mesa_qr_id' => $mesa->id,
            'mesa_qr_numero' => $mesa->numero,
            'mesa_qr_codigo' => $mesa->codigo_qr,
        ]);

        return $this->renderMenu($request, $mesa);
    }

    public function misPedidos(Request $request): JsonResponse
    {
        $token = ClienteToken::resolve($request);
        $pedidos = $this->obtenerPedidosCliente($token);

        return response()
            ->json(['pedidos' => $this->formatearPedidos($pedidos)])
            ->withCookie(ClienteToken::makeCookie($request, $token));
    }

    private function renderMenu(Request $request, ?Mesa $mesaBloqueada): Response
    {
        $token = ClienteToken::resolve($request);

        $categorias = Categoria::where('activo', true)
            ->orderBy('id')
            ->get();

        $productos = Producto::with('categoria')
            ->where('disponible', true)
            ->where(function ($query) {
                $query->whereNull('categoria_id')
                    ->orWhereHas('categoria', fn ($q) => $q->where('activo', true));
            })
            ->orderBy('categoria_id')
            ->orderBy('id')
            ->get();

        $mesas = Mesa::where('activa', true)
            ->orderBy('numero')
            ->get();

        $misPedidos = $this->formatearPedidos($this->obtenerPedidosCliente($token));

        return response()
            ->view('cliente.index', compact(
                'categorias',
                'productos',
                'mesas',
                'mesaBloqueada',
                'misPedidos'
            ))
            ->withCookie(ClienteToken::makeCookie($request, $token));
    }

    private function obtenerPedidosCliente(string $token): Collection
    {
        return Pedido::with(['detalles', 'mesa'])
            ->where('cliente_token', $token)
            ->latest('id')
            ->take(15)
            ->get();
    }

    private function formatearPedidos(Collection $pedidos): array
    {
        return $pedidos->map(fn (Pedido $pedido) => [
            'id' => (int) $pedido->id,
            'numero_turno' => (int) $pedido->numero_turno,
            'mesa_numero' => $pedido->mesa?->numero,
            'nombre_cliente' => $pedido->nombre_cliente,
            'estado' => $pedido->estado,
            'total' => number_format((float) $pedido->total, 2, '.', ''),
            'created_at_human' => $pedido->created_at?->format('H:i') ?? '--:--',
            'detalles' => $pedido->detalles->map(fn ($detalle) => [
                'nombre_producto' => $detalle->nombre_producto,
                'cantidad' => (int) $detalle->cantidad,
                'subtotal' => number_format((float) $detalle->subtotal, 2, '.', ''),
            ])->values()->all(),
        ])->values()->all();
    }
}
