<?php

namespace Tests\Feature;

use App\Events\PedidoCreado;
use App\Models\Categoria;
use App\Models\Mesa;
use App\Models\Pedido;
use App\Models\Producto;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class ClientePedidoFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_ruta_qr_identifica_mesa_activa_y_rechaza_invalida(): void
    {
        $mesaActiva = Mesa::create(['numero' => 2, 'codigo_qr' => 'BICO-MESA-02', 'activa' => true]);
        Mesa::create(['numero' => 9, 'codigo_qr' => 'BICO-MESA-09', 'activa' => false]);

        $this->get('/mesa/' . $mesaActiva->codigo_qr)
            ->assertOk()
            ->assertSee('Mesa 2')
            ->assertSee('BICO-MESA-02')
            ->assertSessionHas('mesa_qr_id', $mesaActiva->id);

        $this->get('/cliente?mesa=BICO-MESA-02')
            ->assertRedirect(route('cliente.mesa', ['codigo_qr' => 'BICO-MESA-02']));

        $this->get('/mesa/BICO-MESA-09')
            ->assertRedirect(route('cliente.index'))
            ->assertSessionHasErrors('mesa');

        $this->get('/mesa/CODIGO-INEXISTENTE')
            ->assertRedirect(route('cliente.index'))
            ->assertSessionHasErrors('mesa');
    }

    public function test_cliente_con_qr_bloqueado_registra_en_su_mesa_y_servidor_calcula_precios(): void
    {
        Event::fake([PedidoCreado::class]);

        $categoria = Categoria::create(['nombre' => 'Pollos a la brasa', 'activo' => true]);
        $producto = Producto::create([
            'categoria_id' => $categoria->id,
            'nombre' => 'Pollo entero',
            'precio' => 75.00,
            'disponible' => true,
        ]);

        $mesa2 = Mesa::create(['numero' => 2, 'codigo_qr' => 'BICO-MESA-02', 'activa' => true]);
        $mesa5 = Mesa::create(['numero' => 5, 'codigo_qr' => 'BICO-MESA-05', 'activa' => true]);

        // Simular escaneo del QR de Mesa 2
        $this->get('/mesa/' . $mesa2->codigo_qr)->assertOk();

        // Intentar manipular mesa_id y precio desde cliente
        $response = $this->postJson('/pedidos', [
            'mesa_id' => $mesa5->id,
            'nombre_cliente' => 'Lucía',
            'idempotency_key' => 'key-test-123',
            'carrito' => json_encode([
                ['id' => $producto->id, 'cantidad' => 1, 'precio' => 0.01, 'nombre' => 'Gratis'],
                ['id' => $producto->id, 'cantidad' => 1, 'precio' => 0.01],
            ]),
        ]);

        $response->assertCreated()
            ->assertJsonPath('turno', 1)
            ->assertJsonPath('pedido.mesa_numero', 2)
            ->assertJsonPath('pedido.total', '150.00');

        $this->assertDatabaseHas('pedidos', [
            'numero_turno' => 1,
            'mesa_id' => $mesa2->id,
            'nombre_cliente' => 'Lucía',
            'total' => 150.00,
            'estado' => 'pendiente',
        ]);

        $this->assertDatabaseHas('pedido_detalles', [
            'producto_id' => $producto->id,
            'cantidad' => 2,
            'precio_unitario' => 75.00,
            'subtotal' => 150.00,
        ]);

        Event::assertDispatched(PedidoCreado::class);
    }

    public function test_rechaza_productos_no_disponibles_y_evita_pedidos_duplicados(): void
    {
        Event::fake([PedidoCreado::class]);

        $categoria = Categoria::create(['nombre' => 'Bebidas', 'activo' => true]);
        $disponible = Producto::create([
            'categoria_id' => $categoria->id,
            'nombre' => 'Gaseosa personal',
            'precio' => 4.00,
            'disponible' => true,
        ]);
        $agotado = Producto::create([
            'categoria_id' => $categoria->id,
            'nombre' => 'Chicha morada',
            'precio' => 12.00,
            'disponible' => false,
        ]);
        $mesa = Mesa::create(['numero' => 1, 'codigo_qr' => 'BICO-MESA-01', 'activa' => true]);

        // Producto agotado debe rechazarse
        $this->postJson('/pedidos', [
            'mesa_id' => $mesa->id,
            'carrito' => json_encode([['id' => $agotado->id, 'cantidad' => 1]]),
            'idempotency_key' => 'key-agotado',
        ])->assertUnprocessable();

        $this->assertDatabaseCount('pedidos', 0);

        // Doble envío con la misma idempotency_key solo crea 1 pedido
        $payload = [
            'mesa_id' => $mesa->id,
            'carrito' => json_encode([['id' => $disponible->id, 'cantidad' => 2]]),
            'idempotency_key' => 'key-unica-001',
        ];

        $this->postJson('/pedidos', $payload)->assertCreated();
        $this->postJson('/pedidos', $payload)->assertCreated();

        $this->assertDatabaseCount('pedidos', 1);
    }

    public function test_cada_cliente_solo_consulta_sus_propios_pedidos_y_no_cambia_estados(): void
    {
        $categoria = Categoria::create(['nombre' => 'Pollos', 'activo' => true]);
        $producto = Producto::create([
            'categoria_id' => $categoria->id,
            'nombre' => 'Cuarto de pollo',
            'precio' => 25.00,
            'disponible' => true,
        ]);
        $mesa1 = Mesa::create(['numero' => 1, 'codigo_qr' => 'BICO-MESA-01', 'activa' => true]);
        $mesa2 = Mesa::create(['numero' => 2, 'codigo_qr' => 'BICO-MESA-02', 'activa' => true]);

        // Pedido de otro cliente en otra sesión/token
        $pedidoAjeno = Pedido::create([
            'numero_turno' => 10,
            'mesa_id' => $mesa2->id,
            'cliente_token' => str_repeat('a', 48),
            'idioma' => 'es',
            'estado' => 'pendiente',
            'total' => 25.00,
        ]);

        // Cliente actual registra su pedido
        $this->postJson('/pedidos', [
            'mesa_id' => $mesa1->id,
            'carrito' => json_encode([['id' => $producto->id, 'cantidad' => 1]]),
            'idempotency_key' => 'key-cliente-propio',
        ])->assertCreated();

        // Solo ve su turno (#11) y nunca el turno ajeno (#10)
        $this->getJson('/cliente/mis-pedidos')
            ->assertOk()
            ->assertJsonCount(1, 'pedidos')
            ->assertJsonPath('pedidos.0.numero_turno', 11)
            ->assertJsonMissing(['numero_turno' => 10]);

        // El cliente no puede cambiar el estado de ningún pedido
        $this->patch(route('pedidos.estado', $pedidoAjeno), ['estado' => 'entregado'])
            ->assertRedirect(route('login'));
    }
}
