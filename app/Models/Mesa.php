<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Mesa extends Model
{
    protected $table = 'mesas';

    protected $fillable = [
        'numero',
        'codigo_qr',
        'activa'
    ];

    protected function casts(): array
    {
        return [
            'numero' => 'integer',
            'activa' => 'boolean',
        ];
    }

    public function pedidos()
    {
        return $this->hasMany(Pedido::class);
    }
}
