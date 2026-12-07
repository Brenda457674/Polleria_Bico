<?php

namespace Tests\Feature;

use App\Events\PedidoCreado;
use App\Events\PedidoEstadoActualizado;
use App\Events\PedidoListo;
use App\Models\Categoria;
use App\Models\Mesa;
use App\Models\Pedido;
use App\Models\Producto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class CocinaTiempoRealTest extends TestCase
{
    use RefreshDatabase;

    public function test_solo_cocina_y_admin_acceden_a_cocina_y_cambian_estados(): void
    {
        $mesa = Mesa::create(['numero' => 1, 'codigo_qr' => 'BICO-MESA-01', 'activa' => true]);
        $pedido = Pedido::create([
            'numero_turno' => 1,
            'mesa_id' => $mesa->id,
            'idioma' => 'es',
            'estado' => 'pendiente',
            'total' => 25.00,
        ]);

        // Invitado / cliente no autenticado
        $this->get('/cocina')->assertRedirect(route('login'));
        $this->getJson('/cocina/pedidos')->assertUnauthorized();
        $this->patchJson(route('pedidos.estado', $pedido), ['estado' => 'preparando'])
            ->assertUnauthorized();

        // Usuario cocina autorizado
        $cocina = User::factory()->cocina()->create();
        $this->actingAs($cocina)->get('/cocina')->assertOk();
        $this->actingAs($cocina)->getJson('/cocina/pedidos')->assertOk();

        // Usuario admin autorizado
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->get('/cocina')->assertOk();
        $this->actingAs($admin)->getJson('/cocina/pedidos')->assertOk();
    }

    public function test_flujo_completo_cliente_cocina_estados_y_prevencion_de_duplicados(): void
    {
        Event::fake([PedidoCreado::class, PedidoEstadoActualizado::class, PedidoListo::class]);

        $categoria = Categoria::create(['nombre' => 'Pollos a la brasa', 'activo' => true]);
        $producto = Producto::create([
            'categoria_id' => $categoria->id,
            'nombre' => 'Medio pollo',
            'precio' => 42.00,
            'disponible' => true,
        ]);
        $mesa = Mesa::create(['numero' => 3, 'codigo_qr' => 'BICO-MESA-03', 'activa' => true]);

        // 1. Cliente crea pedido
        $this->postJson('/pedidos', [
            'mesa_id' => $mesa->id,
            'nombre_cliente' => 'Andrea',
            'idempotency_key' => 'cocina-flow-001',
            'carrito' => json_encode([['id' => $producto->id, 'cantidad' => 1]]),
        ])->assertCreated()->assertJsonPath('turno', 1);

        Event::assertDispatched(PedidoCreado::class, function (PedidoCreado $event) {
            return $event->pedidoData['numero_turno'] === 1
                && $event->pedidoData['mesa_numero'] === 3
                && $event->pedidoData['estado'] === 'pendiente';
        });

        $pedido = Pedido::firstOrFail();
        $cocina = User::factory()->cocina()->create();

        // 2. Aparece en el listado activo de cocina
        $this->actingAs($cocina)
            ->getJson('/cocina/pedidos')
            ->assertOk()
            ->assertJsonCount(1, 'pedidos')
            ->assertJsonPath('pedidos.0.id', $pedido->id)
            ->assertJsonPath('pedidos.0.estado', 'pendiente');

        // 3. Cocina pasa a PREPARANDO (no dispara PedidoListo)
        $this->actingAs($cocina)
            ->patchJson(route('pedidos.estado', $pedido), ['estado' => 'preparando'])
            ->assertOk()
            ->assertJsonPath('duplicado', false)
            ->assertJsonPath('pedido.estado', 'preparando');

        Event::assertDispatched(PedidoEstadoActualizado::class, fn ($e) => $e->pedidoId === $pedido->id && $e->estado === 'preparando');
        Event::assertNotDispatched(PedidoListo::class);

        // 4. Cocina pasa a LISTO (dispara PedidoListo para Llamador y PedidoEstadoActualizado para Cliente)
        $this->actingAs($cocina)
            ->patchJson(route('pedidos.estado', $pedido), ['estado' => 'listo'])
            ->assertOk()
            ->assertJsonPath('duplicado', false)
            ->assertJsonPath('pedido.estado', 'listo');

        Event::assertDispatchedTimes(PedidoListo::class, 1);
        Event::assertDispatched(PedidoEstadoActualizado::class, fn ($e) => $e->pedidoId === $pedido->id && $e->estado === 'listo');

        // 5. Envío repetido a LISTO no genera notificación duplicada
        $this->actingAs($cocina)
            ->patchJson(route('pedidos.estado', $pedido), ['estado' => 'listo'])
            ->assertOk()
            ->assertJsonPath('duplicado', true);

        Event::assertDispatchedTimes(PedidoListo::class, 1);

        // 6. Llamador listos sigue mostrando el turno
        $this->getJson('/llamador/listos')
            ->assertOk()
            ->assertJsonFragment(['id' => $pedido->id, 'numero_turno' => 1]);

        // 7. Cliente ve su estado actualizado a LISTO
        $this->getJson('/cliente/mis-pedidos')
            ->assertOk()
            ->assertJsonPath('pedidos.0.estado', 'listo');

        // 8. Cocina marca ENTREGADO y sale de pendientes activos
        $this->actingAs($cocina)
            ->patchJson(route('pedidos.estado', $pedido), ['estado' => 'entregado'])
            ->assertOk()
            ->assertJsonPath('pedido.estado', 'entregado');

        $this->actingAs($cocina)
            ->getJson('/cocina/pedidos')
            ->assertOk()
            ->assertJsonCount(0, 'pedidos');
    }
}
