<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pedido extends Model
{
    protected $table = 'pedidos';

    protected $fillable = [
        'numero_turno',
        'mesa_id',
        'nombre_cliente',
        'cliente_token',
        'idioma',
        'estado',
        'total',
        'llamado_en'
    ];

    protected function casts(): array
    {
        return [
            'numero_turno' => 'integer',
            'total' => 'decimal:2',
            'llamado_en' => 'datetime',
        ];
    }

    public function detalles()
    {
        return $this->hasMany(PedidoDetalle::class);
    }

    public function mesa()
    {
        return $this->belongsTo(Mesa::class);
    }
}
