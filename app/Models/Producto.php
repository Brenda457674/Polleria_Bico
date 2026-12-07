<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Producto extends Model
{
    protected $table = 'productos';

    protected $fillable = [
        'categoria_id',
        'nombre',
        'descripcion',
        'precio',
        'imagen',
        'disponible'
    ];

    protected $appends = [
        'imagen_url',
    ];

    protected function casts(): array
    {
        return [
            'precio' => 'decimal:2',
            'disponible' => 'boolean',
        ];
    }

    public function categoria()
    {
        return $this->belongsTo(Categoria::class);
    }

    public function getImagenUrlAttribute(): string
    {
        if (! empty($this->imagen)) {
            if (Str::startsWith($this->imagen, ['http://', 'https://', '/'])) {
                return $this->imagen;
            }

            if (file_exists(public_path('images/productos/' . $this->imagen))) {
                return asset('images/productos/' . $this->imagen);
            }

            if (file_exists(public_path('storage/' . $this->imagen))) {
                return asset('storage/' . $this->imagen);
            }

            return asset(ltrim($this->imagen, '/'));
        }

        $mapaPorNombre = [
            'pollo-entero' => 'pollo-entero.jpg',
            'medio-pollo' => 'medio-pollo.jpg',
            'cuarto-de-pollo' => 'cuarto-pollo.jpg',
            'cuarto-pollo' => 'cuarto-pollo.jpg',
            'porcion-de-papas' => 'papas-fritas.jpg',
            'ensalada' => 'ensalada.jpg',
            'gaseosa-personal' => 'gaseosa-personal.jpg',
            'gaseosa-familiar' => 'gaseosa-familiar.jpg',
        ];

        $slug = Str::slug($this->nombre);
        if (isset($mapaPorNombre[$slug]) && file_exists(public_path('images/productos/' . $mapaPorNombre[$slug]))) {
            return asset('images/productos/' . $mapaPorNombre[$slug]);
        }

        $categoria = Str::slug($this->categoria?->nombre ?? '');
        if (str_contains($categoria, 'bebida')) {
            return asset('images/productos/gaseosa-personal.jpg');
        }
        if (str_contains($categoria, 'porcion') || str_contains($categoria, 'extra')) {
            return asset('images/productos/papas-fritas.jpg');
        }

        return asset('images/productos/pollo-entero.jpg');
    }
}
