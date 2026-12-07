<?php

namespace App\Services;

use App\Events\PedidoEstadoActualizado;
use App\Events\PedidoListo;
use App\Models\Pedido;
use Illuminate\Support\Facades\Log;

class PedidoEstadoService
{
    /**
     * Cambia el estado de un pedido evitando notificaciones duplicadas
     * y emitiendo los eventos Reverb correspondientes.
     */
    public function actualizarEstado(Pedido $pedido, string $nuevoEstado): bool
    {
        $estadoAnterior = (string) $pedido->estado;

        if ($estadoAnterior === $nuevoEstado) {
            return false;
        }

        $pedido->estado = $nuevoEstado;

        if ($nuevoEstado === 'listo') {
            $pedido->llamado_en = now();
        }

        $pedido->save();

        try {
            if ($nuevoEstado === 'listo') {
                event(new PedidoListo(
                    (int) $pedido->id,
                    (int) $pedido->numero_turno
                ));
            }

            event(PedidoEstadoActualizado::fromPedido($pedido));
        } catch (\Throwable $e) {
            Log::warning('No se pudo emitir evento de actualización de estado por Reverb.', [
                'pedido_id' => $pedido->id,
                'estado' => $pedido->estado,
                'error' => $e->getMessage(),
            ]);
        }

        return true;
    }
}
