<?php

namespace Tests\Feature;

use App\Events\PedidoEstadoActualizado;
use App\Events\PedidoListo;
use App\Models\Categoria;
use App\Models\Mesa;
use App\Models\Pedido;
use App\Models\Producto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    public function test_rutas_admin_requieren_autenticacion_y_rol_admin(): void
    {
        $mesa = Mesa::create(['numero' => 1, 'codigo_qr' => 'BICO-MESA-01', 'activa' => true]);
        $pedido = Pedido::create([
            'numero_turno' => 1,
            'mesa_id' => $mesa->id,
            'idioma' => 'es',
            'estado' => 'pendiente',
            'total' => 25.00,
        ]);

        $rutasGet = [
            route('admin.dashboard'),
            route('admin.categorias.index'),
            route('admin.productos.index'),
            route('admin.mesas.index'),
            route('admin.mesas.imprimir'),
            route('admin.mesas.qr', $mesa),
            route('admin.pedidos.index'),
            route('admin.pedidos.show', $pedido),
            route('admin.users.index'),
        ];

        foreach ($rutasGet as $ruta) {
            $this->get($ruta)->assertRedirect(route('login'));
        }

        $cocina = User::factory()->cocina()->create();
        foreach ($rutasGet as $ruta) {
            $this->actingAs($cocina)->get($ruta)->assertForbidden();
        }

        $this->actingAs($cocina)
            ->post(route('admin.categorias.store'), ['nombre' => 'Test'])
            ->assertForbidden();
        $this->actingAs($cocina)
            ->patch(route('admin.pedidos.estado', $pedido), ['estado' => 'listo'])
            ->assertForbidden();
    }

    public function test_dashboard_admin_muestra_metricas_reales_y_excluye_cancelados(): void
    {
        $admin = User::factory()->admin()->create();
        $cat = Categoria::create(['nombre' => 'Pollos a la brasa', 'activo' => true]);
        $prod = Producto::create([
            'categoria_id' => $cat->id,
            'nombre' => 'Cuarto de pollo',
            'precio' => 25.00,
            'disponible' => true,
        ]);
        $mesa = Mesa::create(['numero' => 1, 'codigo_qr' => 'BICO-MESA-01', 'activa' => true]);

        $p1 = Pedido::create([
            'numero_turno' => 1,
            'mesa_id' => $mesa->id,
            'idioma' => 'es',
            'estado' => 'entregado',
            'total' => 50.00,
        ]);
        $p1->detalles()->create([
            'producto_id' => $prod->id,
            'nombre_producto' => $prod->nombre,
            'cantidad' => 2,
            'precio_unitario' => 25.00,
            'subtotal' => 50.00,
        ]);

        Pedido::create([
            'numero_turno' => 2,
            'mesa_id' => $mesa->id,
            'idioma' => 'es',
            'estado' => 'cancelado',
            'total' => 100.00,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('S/ 50.00')
            ->assertSee('Cuarto de pollo')
            ->assertSee('#001');
    }

    public function test_crud_completo_de_categorias(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post(route('admin.categorias.store'), [
                'nombre' => 'Combos familiares',
                'activo' => '1',
            ])
            ->assertRedirect(route('admin.categorias.index'));

        $categoria = Categoria::where('nombre', 'Combos familiares')->firstOrFail();
        $this->assertTrue($categoria->activo);

        // No permite duplicados
        $this->actingAs($admin)
            ->post(route('admin.categorias.store'), [
                'nombre' => 'Combos familiares',
                'activo' => '1',
            ])
            ->assertSessionHasErrors('nombre');

        // Actualizar
        $this->actingAs($admin)
            ->put(route('admin.categorias.update', $categoria), [
                'nombre' => 'Combos especiales',
                'activo' => '1',
            ])
            ->assertRedirect(route('admin.categorias.index'));

        $this->assertDatabaseHas('categorias', [
            'id' => $categoria->id,
            'nombre' => 'Combos especiales',
        ]);

        // Toggle
        $this->actingAs($admin)
            ->patch(route('admin.categorias.toggle', $categoria))
            ->assertRedirect(route('admin.categorias.index'));

        $this->assertFalse($categoria->fresh()->activo);
    }

    public function test_crud_completo_de_productos_con_fotografia_y_slug_cuarto(): void
    {
        Storage::fake('public');

        $admin = User::factory()->admin()->create();
        $cat = Categoria::create(['nombre' => 'Pollos a la brasa', 'activo' => true]);

        // Verificar corrección de fallback de imagen para Cuarto de pollo
        $cuarto = Producto::create([
            'categoria_id' => $cat->id,
            'nombre' => 'Cuarto de pollo',
            'precio' => 25.00,
            'disponible' => true,
        ]);
        $this->assertStringEndsWith('/images/productos/cuarto-pollo.jpg', $cuarto->imagen_url);

        // Crear producto con imagen PNG válida (sin requerir extensión GD)
        $pngValido = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');
        $foto = UploadedFile::fake()->createWithContent('mostrito.png', $pngValido);

        $this->actingAs($admin)
            ->post(route('admin.productos.store'), [
                'categoria_id' => $cat->id,
                'nombre' => 'Mostrito Bico',
                'descripcion' => 'Cuarto de pollo con arroz chaufa y papas',
                'precio' => 28.50,
                'imagen' => $foto,
                'disponible' => '1',
            ])
            ->assertRedirect(route('admin.productos.index'));

        $producto = Producto::where('nombre', 'Mostrito Bico')->firstOrFail();
        $this->assertNotNull($producto->imagen);
        Storage::disk('public')->assertExists($producto->imagen);

        // Actualizar y quitar imagen
        $rutaAnterior = $producto->imagen;
        $this->actingAs($admin)
            ->put(route('admin.productos.update', $producto), [
                'categoria_id' => $cat->id,
                'nombre' => 'Mostrito Clásico',
                'descripcion' => 'Con cremas de la casa',
                'precio' => 30.00,
                'quitar_imagen' => '1',
                'disponible' => '1',
            ])
            ->assertRedirect(route('admin.productos.index'));

        $producto->refresh();
        $this->assertSame('Mostrito Clásico', $producto->nombre);
        $this->assertNull($producto->imagen);
        Storage::disk('public')->assertMissing($rutaAnterior);

        // Toggle disponibilidad
        $this->actingAs($admin)
            ->patch(route('admin.productos.toggle', $producto))
            ->assertRedirect(route('admin.productos.index'));

        $this->assertFalse($producto->fresh()->disponible);

        // Filtro en listado
        $this->actingAs($admin)
            ->get(route('admin.productos.index', ['estado' => 'inactivo', 'buscar' => 'Mostrito']))
            ->assertOk()
            ->assertSee('Mostrito Clásico');
    }

    public function test_gestion_de_mesas_y_generacion_descarga_impresion_qr(): void
    {
        $admin = User::factory()->admin()->create();

        // Crear mesa con código QR autogenerado
        $this->actingAs($admin)
            ->post(route('admin.mesas.store'), [
                'numero' => 6,
                'activa' => '1',
            ])
            ->assertRedirect(route('admin.mesas.index'));

        $mesa6 = Mesa::where('numero', 6)->firstOrFail();
        $this->assertSame('BICO-MESA-06', $mesa6->codigo_qr);

        // Vista admin mesas muestra el QR SVG y URL
        $this->actingAs($admin)
            ->get(route('admin.mesas.index', ['base' => 'http://192.168.1.50:8000']))
            ->assertOk()
            ->assertSee('Mesa 6')
            ->assertSee('http://192.168.1.50:8000/mesa/BICO-MESA-06')
            ->assertSee('<svg', false);

        // Descarga SVG del QR
        $descarga = $this->actingAs($admin)
            ->get(route('admin.mesas.qr', ['mesa' => $mesa6, 'base' => 'http://192.168.1.50:8000']));

        $descarga->assertOk()
            ->assertHeader('Content-Type', 'image/svg+xml; charset=UTF-8');
        $this->assertStringContainsString('<svg', $descarga->getContent());

        // Vista de impresión solo incluye mesas activas
        $mesaInactiva = Mesa::create(['numero' => 7, 'codigo_qr' => 'BICO-MESA-07', 'activa' => false]);

        $this->actingAs($admin)
            ->get(route('admin.mesas.imprimir'))
            ->assertOk()
            ->assertSee('BICO-MESA-06')
            ->assertDontSee($mesaInactiva->codigo_qr);

        // El código QR generado funciona realmente en la ruta pública del cliente
        $this->get('/mesa/' . $mesa6->codigo_qr)
            ->assertOk()
            ->assertSee('Mesa 6');
    }

    public function test_historial_pedidos_filtros_y_cambio_estado_notifica_reverb(): void
    {
        Event::fake([PedidoListo::class, PedidoEstadoActualizado::class]);

        $admin = User::factory()->admin()->create();
        $mesa1 = Mesa::create(['numero' => 1, 'codigo_qr' => 'BICO-MESA-01', 'activa' => true]);
        $mesa2 = Mesa::create(['numero' => 2, 'codigo_qr' => 'BICO-MESA-02', 'activa' => true]);
        $cat = Categoria::create(['nombre' => 'Pollos', 'activo' => true]);
        $prod = Producto::create(['categoria_id' => $cat->id, 'nombre' => 'Medio pollo', 'precio' => 42.00, 'disponible' => true]);

        $pedido1 = Pedido::create([
            'numero_turno' => 1,
            'mesa_id' => $mesa1->id,
            'nombre_cliente' => 'Mateo',
            'idioma' => 'es',
            'estado' => 'pendiente',
            'total' => 42.00,
        ]);
        $pedido1->detalles()->create([
            'producto_id' => $prod->id,
            'nombre_producto' => $prod->nombre,
            'cantidad' => 1,
            'precio_unitario' => 42.00,
            'subtotal' => 42.00,
        ]);

        Pedido::create([
            'numero_turno' => 2,
            'mesa_id' => $mesa2->id,
            'nombre_cliente' => 'Sofía',
            'idioma' => 'es',
            'estado' => 'cancelado',
            'total' => 99.00,
        ]);

        // Filtro por búsqueda y mesa
        $this->actingAs($admin)
            ->get(route('admin.pedidos.index', ['buscar' => 'Mateo', 'mesa_id' => $mesa1->id]))
            ->assertOk()
            ->assertSee('Mateo')
            ->assertDontSee('Sofía');

        // Ver detalle
        $this->actingAs($admin)
            ->get(route('admin.pedidos.show', $pedido1))
            ->assertOk()
            ->assertSee('Medio pollo')
            ->assertSee('S/ 42.00');

        // Cambiar estado desde Admin a LISTO debe notificar a Cocina, Cliente y Llamador
        $this->actingAs($admin)
            ->patch(route('admin.pedidos.estado', $pedido1), ['estado' => 'listo'])
            ->assertRedirect();

        $pedido1->refresh();
        $this->assertSame('listo', $pedido1->estado);
        $this->assertNotNull($pedido1->llamado_en);

        Event::assertDispatched(PedidoListo::class, fn (PedidoListo $e) => $e->pedidoId === $pedido1->id && $e->numeroTurno === 1);
        Event::assertDispatched(PedidoEstadoActualizado::class, fn (PedidoEstadoActualizado $e) => $e->pedidoId === $pedido1->id && $e->estado === 'listo');

        // Llamador refleja inmediatamente el turno listo
        $this->getJson('/llamador/listos')
            ->assertOk()
            ->assertJsonFragment(['id' => $pedido1->id, 'numero_turno' => 1]);
    }

    public function test_gestion_de_usuarios_y_protecciones_de_seguridad(): void
    {
        $admin = User::factory()->admin()->create([
            'name' => 'Admin Principal',
            'email' => 'admin.principal@polleriabico.com',
        ]);

        // Crear usuario cocina
        $this->actingAs($admin)
            ->post(route('admin.users.store'), [
                'name' => 'Cocinero Noche',
                'email' => 'noche@polleriabico.com',
                'role' => 'cocina',
                'password' => 'Cocina2026!',
                'password_confirmation' => 'Cocina2026!',
                'activo' => '1',
            ])
            ->assertRedirect(route('admin.users.index'));

        $cocinero = User::where('email', 'noche@polleriabico.com')->firstOrFail();
        $this->assertSame('cocina', $cocinero->role);

        // No puede desactivar su propia cuenta ni quitarse su propio rol admin
        $this->actingAs($admin)
            ->patch(route('admin.users.toggle', $admin))
            ->assertSessionHasErrors('user');
        $this->assertTrue($admin->fresh()->activo);

        $this->actingAs($admin)
            ->put(route('admin.users.update', $admin), [
                'name' => $admin->name,
                'email' => $admin->email,
                'role' => 'cocina',
                'activo' => '1',
            ])
            ->assertSessionHasErrors('user');
        $this->assertSame('admin', $admin->fresh()->role);

        // Toggle del cocinero sí funciona
        $this->actingAs($admin)
            ->patch(route('admin.users.toggle', $cocinero))
            ->assertRedirect(route('admin.users.index'));
        $this->assertFalse($cocinero->fresh()->activo);
    }
}
