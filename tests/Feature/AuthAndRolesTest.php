<?php

namespace Tests\Feature;

use App\Events\PedidoListo;
use App\Models\Categoria;
use App\Models\Mesa;
use App\Models\Pedido;
use App\Models\Producto;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class AuthAndRolesTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_crea_usuarios_y_catalogo_inicial_sin_duplicar(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseCount('users', 2);
        $this->assertDatabaseHas('users', [
            'email' => 'admin@polleriabico.com',
            'role' => 'admin',
            'activo' => true,
        ]);
        $this->assertDatabaseHas('users', [
            'email' => 'cocina@polleriabico.com',
            'role' => 'cocina',
            'activo' => true,
        ]);

        $this->assertDatabaseCount('categorias', 3);
        $this->assertDatabaseCount('productos', 7);
        $this->assertDatabaseCount('mesas', 5);
    }

    public function test_invitado_es_redirigido_a_login_en_cocina_admin_y_cambio_de_estado(): void
    {
        $mesa = Mesa::create(['numero' => 1, 'codigo_qr' => 'BICO-MESA-01', 'activa' => true]);
        $pedido = Pedido::create([
            'numero_turno' => 1,
            'mesa_id' => $mesa->id,
            'idioma' => 'es',
            'estado' => 'pendiente',
            'total' => 25.00,
        ]);

        $this->get('/cocina')->assertRedirect(route('login'));
        $this->get('/admin')->assertRedirect(route('login'));
        $this->patch(route('pedidos.estado', $pedido), ['estado' => 'preparando'])
            ->assertRedirect(route('login'));
    }

    public function test_cocina_puede_iniciar_sesion_y_ver_cocina_pero_no_admin(): void
    {
        $cocina = User::factory()->cocina()->create([
            'email' => 'cocina.test@polleriabico.com',
            'password' => 'ClaveSegura#2026',
        ]);

        $this->post('/login', [
            'email' => 'cocina.test@polleriabico.com',
            'password' => 'ClaveSegura#2026',
        ])->assertRedirect(route('cocina.index'));

        $this->actingAs($cocina)->get('/cocina')->assertOk();
        $this->actingAs($cocina)->get('/admin')->assertForbidden();
    }

    public function test_admin_puede_acceder_a_admin_y_cocina(): void
    {
        $admin = User::factory()->admin()->create([
            'email' => 'admin.test@polleriabico.com',
            'password' => 'ClaveSegura#2026',
        ]);

        $this->post('/login', [
            'email' => 'admin.test@polleriabico.com',
            'password' => 'ClaveSegura#2026',
        ])->assertRedirect(route('admin.dashboard'));

        $this->actingAs($admin)->get('/admin')->assertOk();
        $this->actingAs($admin)->get('/cocina')->assertOk();
    }

    public function test_usuario_inactivo_no_puede_iniciar_sesion(): void
    {
        User::factory()->cocina()->inactivo()->create([
            'email' => 'inactivo@polleriabico.com',
            'password' => 'ClaveSegura#2026',
        ]);

        $this->post('/login', [
            'email' => 'inactivo@polleriabico.com',
            'password' => 'ClaveSegura#2026',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_cliente_llamador_y_flujo_de_pedido_listo_siguen_funcionando(): void
    {
        Event::fake([PedidoListo::class]);

        $categoria = Categoria::create(['nombre' => 'Pollos', 'activo' => true]);
        $producto = Producto::create([
            'categoria_id' => $categoria->id,
            'nombre' => 'Cuarto de pollo',
            'precio' => 25.00,
            'disponible' => true,
        ]);
        $mesa = Mesa::create(['numero' => 1, 'codigo_qr' => 'BICO-MESA-01', 'activa' => true]);

        $this->get('/cliente')->assertOk()->assertSee('Cuarto de pollo');
        $this->get('/llamador')->assertOk();

        $this->post('/pedidos', [
            'mesa_id' => $mesa->id,
            'carrito' => json_encode([['id' => $producto->id, 'cantidad' => 2]]),
            'idioma' => 'es',
        ])->assertRedirect('/cliente')->assertSessionHas('turno', 1);

        $pedido = Pedido::firstOrFail();

        $cocina = User::factory()->cocina()->create();

        $this->actingAs($cocina)
            ->patch(route('pedidos.estado', $pedido), ['estado' => 'listo'])
            ->assertRedirect();

        $this->assertDatabaseHas('pedidos', [
            'id' => $pedido->id,
            'estado' => 'listo',
        ]);

        Event::assertDispatched(PedidoListo::class, fn (PedidoListo $event) => $event->pedidoId === $pedido->id && $event->numeroTurno === 1);

        $this->getJson('/llamador/listos')
            ->assertOk()
            ->assertJsonFragment(['id' => $pedido->id, 'numero_turno' => 1]);
    }
}
