<?php

namespace App\Http\Resources\Api;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PedidoResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'             => (int) $this->id,
            'numero_turno'   => (int) $this->numero_turno,
            'mesa_numero'    => $this->mesa?->numero,
            'nombre_cliente' => $this->nombre_cliente,
            'estado'         => $this->estado,
            'total'          => (float) $this->total,
            'creado'         => $this->created_at?->format('Y-m-d H:i'),
            'detalles'       => $this->detalles->map(fn ($d) => [
                'producto'        => $d->nombre_producto,
                'cantidad'        => (int) $d->cantidad,
                'precio_unitario' => (float) $d->precio_unitario,
                'subtotal'        => (float) $d->subtotal,
            ])->values(),
        ];
    }
}
