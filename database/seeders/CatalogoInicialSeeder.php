<?php

namespace Database\Seeders;

use App\Models\Categoria;
use App\Models\Mesa;
use App\Models\Producto;
use Illuminate\Database\Seeder;

class CatalogoInicialSeeder extends Seeder
{
    /**
     * Siembra categorías, productos y mesas iniciales sin duplicar registros existentes.
     */
    public function run(): void
    {
        $categorias = [
            'Pollos a la brasa' => [
                ['nombre' => 'Pollo entero', 'descripcion' => 'Pollo a la brasa con papas y ensalada', 'precio' => 75.00, 'imagen' => 'pollo-entero.jpg'],
                ['nombre' => 'Medio pollo', 'descripcion' => 'Medio pollo a la brasa con guarnicion', 'precio' => 42.00, 'imagen' => 'medio-pollo.jpg'],
                ['nombre' => 'Cuarto de pollo', 'descripcion' => 'Cuarto de pollo con papas y ensalada', 'precio' => 25.00, 'imagen' => 'cuarto-pollo.jpg'],
            ],
            'Porciones y extras' => [
                ['nombre' => 'Porcion de papas', 'descripcion' => 'Papas fritas crocantes', 'precio' => 12.00, 'imagen' => 'papas-fritas.jpg'],
                ['nombre' => 'Ensalada', 'descripcion' => 'Ensalada fresca de la casa', 'precio' => 8.00, 'imagen' => 'ensalada.jpg'],
            ],
            'Bebidas' => [
                ['nombre' => 'Gaseosa personal', 'descripcion' => 'Botella personal', 'precio' => 4.00, 'imagen' => 'gaseosa-personal.jpg'],
                ['nombre' => 'Gaseosa familiar', 'descripcion' => 'Botella familiar', 'precio' => 10.00, 'imagen' => 'gaseosa-personal.jpg'],
            ],
        ];

        foreach ($categorias as $nombreCategoria => $productos) {
            $categoria = Categoria::firstOrCreate(
                ['nombre' => $nombreCategoria],
                ['activo' => true]
            );

            foreach ($productos as $prod) {
                Producto::firstOrCreate(
                    ['nombre' => $prod['nombre']],
                    [
                        'categoria_id' => $categoria->id,
                        'descripcion' => $prod['descripcion'],
                        'precio' => $prod['precio'],
                        'imagen' => $prod['imagen'],
                        'disponible' => true,
                    ]
                );
            }
        }

        for ($numero = 1; $numero <= 5; $numero++) {
            $codigo = 'BICO-MESA-' . str_pad((string) $numero, 2, '0', STR_PAD_LEFT);

            Mesa::firstOrCreate(
                ['numero' => $numero],
                [
                    'codigo_qr' => $codigo,
                    'activa' => true,
                ]
            );
        }
    }
}
