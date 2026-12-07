<?php

namespace App\Http\Controllers;

use App\Events\PedidoCreado;
use App\Models\Mesa;
use App\Models\Pedido;
use App\Models\Producto;
use App\Services\PedidoEstadoService;
use App\Support\ClienteToken;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PedidoController extends Controller
{
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $token = ClienteToken::resolve($request);

        $validated = $request->validate([
            'mesa_id' => [
                'required',
                'integer',
                Rule::exists('mesas', 'id')->where('activa', 1),
            ],
            'carrito' => ['required', 'json'],
            'nombre_cliente' => ['nullable', 'string', 'max:80'],
            'idioma' => ['nullable', 'in:es,en,pt'],
            'idempotency_key' => ['nullable', 'string', 'max:64'],
        ], [
            'mesa_id.required' => __('bico.order_messages.select_table'),
            'mesa_id.exists' => __('bico.order_messages.table_unavailable'),
            'carrito.required' => __('bico.order_messages.cart_required'),
        ]);

        // Si el cliente llegó escaneando el QR de una mesa, se respeta esa mesa en el servidor.
        $mesaId = (int) $validated['mesa_id'];
        if ($request->session()->has('mesa_qr_id')) {
            $mesaQr = Mesa::where('id', $request->session()->get('mesa_qr_id'))
                ->where('activa', true)
                ->first();

            if ($mesaQr) {
                $mesaId = (int) $mesaQr->id;
            }
        }

        $carrito = json_decode($validated['carrito'], true);

        if (! is_array($carrito) || count($carrito) === 0 || count($carrito) > 30) {
            return $this->errorCarrito($request, __('bico.order_messages.cart_invalid'));
        }

        $cantidadesPorProducto = [];
        foreach ($carrito as $item) {
            if (! is_array($item)) {
                continue;
            }

            $productoId = (int) ($item['id'] ?? 0);
            $cantidad = (int) ($item['cantidad'] ?? 0);

            if ($productoId <= 0 || $cantidad <= 0) {
                continue;
            }

            $acumulado = ($cantidadesPorProducto[$productoId] ?? 0) + $cantidad;
            $cantidadesPorProducto[$productoId] = max(1, min(50, $acumulado));
        }

        if ($cantidadesPorProducto === []) {
            return $this->errorCarrito($request, __('bico.order_messages.cart_invalid'));
        }

        $productos = Producto::whereIn('id', array_keys($cantidadesPorProducto))
            ->where('disponible', true)
            ->where(function ($query) {
                $query->whereNull('categoria_id')
                    ->orWhereHas('categoria', fn ($q) => $q->where('activo', true));
            })
            ->get()
            ->keyBy('id');

        if ($productos->count() !== count($cantidadesPorProducto)) {
            return $this->errorCarrito($request, __('bico.order_messages.products_unavailable'));
        }

        // Protección contra doble envío o reenvíos accidentales
        $idempotencyKey = trim((string) ($validated['idempotency_key'] ?? ''));
        $lockKey = $idempotencyKey !== ''
            ? "bico_order_idem:{$token}:{$idempotencyKey}"
            : "bico_order_burst:{$token}";

        if (! Cache::add($lockKey, 'processing', $idempotencyKey !== '' ? now()->addMinutes(3) : now()->addSeconds(3))) {
            $pedidoExistenteId = Cache::get("{$lockKey}:pedido_id");
            if ($pedidoExistenteId) {
                $pedidoExistente = Pedido::with(['detalles', 'mesa'])
                    ->where('id', $pedidoExistenteId)
                    ->where('cliente_token', $token)
                    ->first();

                if ($pedidoExistente) {
                    return $this->respuestaPedidoCreado($request, $pedidoExistente, $token);
                }
            }

            return $this->errorCarrito($request, __('bico.order_messages.processing_wait'));
        }

        $nombreCliente = isset($validated['nombre_cliente'])
            ? trim(strip_tags($validated['nombre_cliente']))
            : null;
        if ($nombreCliente === '') {
            $nombreCliente = null;
        }

        try {
            $pedido = $this->crearPedidoConTurnoSeguro(
                mesaId: $mesaId,
                token: $token,
                nombreCliente: $nombreCliente,
                idioma: $validated['idioma'] ?? app()->getLocale(),
                cantidadesPorProducto: $cantidadesPorProducto,
                productos: $productos,
            );
        } catch (\Throwable $e) {
            Cache::forget($lockKey);
            throw $e;
        }

        if ($idempotencyKey !== '') {
            Cache::put("{$lockKey}:pedido_id", $pedido->id, now()->addMinutes(3));
        }

        try {
            event(new PedidoCreado($pedido));
        } catch (\Throwable $e) {
            Log::warning('No se pudo emitir el evento PedidoCreado por Reverb.', [
                'pedido_id' => $pedido->id,
                'error' => $e->getMessage(),
            ]);
        }

        return $this->respuestaPedidoCreado($request, $pedido, $token);
    }

    public function cambiarEstado(Request $request, Pedido $pedido, PedidoEstadoService $estadoService): RedirectResponse|JsonResponse
    {
        $request->validate([
            'estado' => 'required|in:pendiente,preparando,listo,entregado,cancelado',
        ]);

        $cambiado = $estadoService->actualizarEstado($pedido, (string) $request->estado);

        // Verificar que el pedido pertenece a un cliente (tiene token) - seguridad adicional
        if (! $pedido->cliente_token) {
            return $request->expectsJson()
                ? response()->json(['ok' => false, 'mensaje' => 'Pedido inválido'])
                : back()->with('mensaje', 'Pedido inválido');
        }

        if (! $cambiado) {
            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => true,
                    'duplicado' => true,
                    'mensaje' => __('bico.order_messages.already_in_status'),
                    'pedido' => [
                        'id' => (int) $pedido->id,
                        'numero_turno' => (int) $pedido->numero_turno,
                        'estado' => $pedido->estado,
                    ],
                ]);
            }

            return back()->with('mensaje', __('bico.order_messages.already_in_status'));
        }

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'duplicado' => false,
                'mensaje' => __('bico.order_messages.updated_ok'),
                'pedido' => [
                    'id' => (int) $pedido->id,
                    'numero_turno' => (int) $pedido->numero_turno,
                    'estado' => $pedido->estado,
                ],
            ]);
        }

        return back()->with('mensaje', __('bico.order_messages.updated_ok'));
    }

    private function crearPedidoConTurnoSeguro(
        int $mesaId,
        string $token,
        ?string $nombreCliente,
        string $idioma,
        array $cantidadesPorProducto,
        $productos,
    ): Pedido {
        $intentos = 0;

        while (true) {
            $intentos++;

            try {
                return DB::transaction(function () use (
                    $mesaId,
                    $token,
                    $nombreCliente,
                    $idioma,
                    $cantidadesPorProducto,
                    $productos
                ) {
                    $total = 0;
                    $detalles = [];

                    foreach ($cantidadesPorProducto as $productoId => $cantidad) {
                        $producto = $productos->get($productoId);
                        $precioUnitario = round((float) $producto->precio, 2);
                        $subtotal = round($precioUnitario * $cantidad, 2);
                        $total = round($total + $subtotal, 2);

                        $detalles[] = [
                            'producto_id' => $producto->id,
                            'nombre_producto' => $producto->nombre,
                            'cantidad' => $cantidad,
                            'precio_unitario' => $precioUnitario,
                            'subtotal' => $subtotal,
                        ];
                    }

                    $ultimoTurno = (int) DB::table('pedidos')
                        ->lockForUpdate()
                        ->max('numero_turno');

                    $pedido = Pedido::create([
                        'numero_turno' => $ultimoTurno + 1,
                        'mesa_id' => $mesaId,
                        'nombre_cliente' => $nombreCliente,
                        'cliente_token' => $token,
                        'idioma' => $idioma,
                        'estado' => 'pendiente',
                        'total' => $total,
                    ]);

                    foreach ($detalles as $detalle) {
                        $pedido->detalles()->create($detalle);
                    }

                    return $pedido->load(['detalles', 'mesa']);
                });
            } catch (QueryException $e) {
                $sqlState = $e->errorInfo[0] ?? '';
                if ($intentos < 3 && $sqlState === '23000') {
                    continue;
                }

                throw $e;
            }
        }
    }

    private function errorCarrito(Request $request, string $mensaje): RedirectResponse|JsonResponse
    {
        if ($request->expectsJson()) {
            throw ValidationException::withMessages(['carrito' => $mensaje]);
        }

        return back()->withInput()->withErrors(['carrito' => $mensaje]);
    }

    private function respuestaPedidoCreado(Request $request, Pedido $pedido, string $token): RedirectResponse|JsonResponse
    {
        $cookie = ClienteToken::makeCookie($request, $token);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'mensaje' => __('bico.order_messages.created_ok'),
                'turno' => (int) $pedido->numero_turno,
                'pedido' => [
                    'id' => (int) $pedido->id,
                    'numero_turno' => (int) $pedido->numero_turno,
                    'mesa_numero' => $pedido->mesa?->numero,
                    'nombre_cliente' => $pedido->nombre_cliente,
                    'estado' => $pedido->estado,
                    'total' => number_format((float) $pedido->total, 2, '.', ''),
                    'created_at_human' => $pedido->created_at?->format('H:i') ?? now()->format('H:i'),
                    'detalles' => $pedido->detalles->map(fn ($d) => [
                        'nombre_producto' => $d->nombre_producto,
                        'cantidad' => (int) $d->cantidad,
                        'subtotal' => number_format((float) $d->subtotal, 2, '.', ''),
                    ])->values()->all(),
                ],
            ], 201)->withCookie($cookie);
        }

        $codigoQr = $request->session()->get('mesa_qr_codigo');
        $redirect = $codigoQr
            ? redirect()->route('cliente.mesa', ['codigo_qr' => $codigoQr])
            : redirect()->route('cliente.index');

        return $redirect
            ->with('turno', $pedido->numero_turno)
            ->withCookie($cookie);
    }
}
