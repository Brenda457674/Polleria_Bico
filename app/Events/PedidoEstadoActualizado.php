<?php

namespace App\Events;

use App\Models\Pedido;
use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class PedidoEstadoActualizado implements ShouldBroadcastNow
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public int $pedidoId,
        public int $numeroTurno,
        public string $estado,
        public ?int $mesaNumero = null,
        public ?string $llamadoEn = null,
    ) {}

    public static function fromPedido(Pedido $pedido): self
    {
        $pedido->loadMissing('mesa');

        return new self(
            pedidoId: (int) $pedido->id,
            numeroTurno: (int) $pedido->numero_turno,
            estado: (string) $pedido->estado,
            mesaNumero: $pedido->mesa?->numero,
            llamadoEn: $pedido->llamado_en?->toIso8601String(),
        );
    }

    public function broadcastOn(): array
    {
        return [
            new Channel('pedidos'),
        ];
    }

    public function broadcastAs(): string
    {
        return 'pedido.actualizado';
    }

    public function broadcastWith(): array
    {
        return [
            'pedido_id' => $this->pedidoId,
            'numero_turno' => $this->numeroTurno,
            'estado' => $this->estado,
            'mesa_numero' => $this->mesaNumero,
            'llamado_en' => $this->llamadoEn,
        ];
    }
}
