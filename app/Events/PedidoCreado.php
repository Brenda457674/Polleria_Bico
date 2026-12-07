<?php

namespace App\Events;

use App\Models\Pedido;
use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class PedidoCreado implements ShouldBroadcastNow
{
    use Dispatchable, SerializesModels;

    public array $pedidoData;

    public function __construct(Pedido $pedido)
    {
        $pedido->loadMissing(['detalles', 'mesa']);

        $this->pedidoData = [
            'id' => (int) $pedido->id,
            'numero_turno' => (int) $pedido->numero_turno,
            'mesa_id' => $pedido->mesa_id ? (int) $pedido->mesa_id : null,
            'mesa_numero' => $pedido->mesa?->numero,
            'nombre_cliente' => $pedido->nombre_cliente,
            'estado' => $pedido->estado,
            'total' => (float) $pedido->total,
            'created_at' => $pedido->created_at?->toIso8601String(),
            'created_at_human' => $pedido->created_at?->format('H:i'),
            'detalles' => $pedido->detalles->map(fn ($d) => [
                'nombre_producto' => $d->nombre_producto,
                'cantidad' => (int) $d->cantidad,
                'subtotal' => (float) $d->subtotal,
            ])->values()->all(),
        ];
    }

    public function broadcastOn(): array
    {
        return [
            new Channel('pedidos'),
        ];
    }

    public function broadcastAs(): string
    {
        return 'pedido.creado';
    }

    public function broadcastWith(): array
    {
        return $this->pedidoData;
    }
}
