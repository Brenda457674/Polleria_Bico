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
use App\Support\LocaleManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class InternationalizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_idioma_predeterminado_es_espanol_y_mantiene_soles_y_marca(): void
    {
        $cat = Categoria::create(['nombre' => 'Pollos a la brasa', 'activo' => true]);
        Producto::create([
            'categoria_id' => $cat->id,
            'nombre' => 'Pollo entero',
            'descripcion' => 'Pollo a la brasa con papas y ensalada',
            'precio' => 75.00,
            'disponible' => true,
        ]);

        $this->get('/cliente')
            ->assertOk()
            ->assertSee('Pollería Bico')
            ->assertSee('Nuestra Carta')
            ->assertSee('Pollos a la brasa')
            ->assertSee('Pollo entero')
            ->assertSee('S/ 75.00');
    }

    public function test_cambio_a_ingles_y_portugues_persiste_entre_paginas_y_conserva_qr(): void
    {
        $cat = Categoria::create(['nombre' => 'Pollos a la brasa', 'activo' => true]);
        Producto::create([
            'categoria_id' => $cat->id,
            'nombre' => 'Pollo entero',
            'descripcion' => 'Pollo a la brasa con papas y ensalada',
            'precio' => 75.00,
            'disponible' => true,
        ]);
        $mesa = Mesa::create(['numero' => 2, 'codigo_qr' => 'BICO-MESA-02', 'activa' => true]);

        // Escanear QR de mesa 2 primero
        $this->get('/mesa/' . $mesa->codigo_qr)
            ->assertOk()
            ->assertSessionHas('mesa_qr_id', $mesa->id);

        // Cambiar a inglés
        $this->post(route('locale.switch'), ['locale' => 'en'])
            ->assertRedirect()
            ->assertCookie(LocaleManager::COOKIE_NAME, 'en')
            ->assertSessionHas(LocaleManager::SESSION_KEY, 'en')
            ->assertSessionHas('mesa_qr_id', $mesa->id);

        $this->get('/cliente')
            ->assertOk()
            ->assertSee('Pollería Bico')
            ->assertSee('Our Menu')
            ->assertSee('Rotisserie Chicken')
            ->assertSee('Whole Chicken')
            ->assertSee('S/ 75.00')
            ->assertSee('Table 2');

        $this->get('/login')
            ->assertOk()
            ->assertSee('Sign in to system');

        // Cambiar a portugués
        $this->post(route('locale.switch'), ['locale' => 'pt'])
            ->assertRedirect()
            ->assertCookie(LocaleManager::COOKIE_NAME, 'pt')
            ->assertSessionHas(LocaleManager::SESSION_KEY, 'pt');

        $this->get('/cliente')
            ->assertOk()
            ->assertSee('Pollería Bico')
            ->assertSee('Nosso Cardápio')
            ->assertSee('Frangos na Brasa')
            ->assertSee('Frango Inteiro')
            ->assertSee('S/ 75.00');
    }

    public function test_pedido_guarda_idioma_y_no_altera_datos_historicos_ni_reverb(): void
    {
        Event::fake([PedidoCreado::class, PedidoEstadoActualizado::class, PedidoListo::class]);

        $cat = Categoria::create(['nombre' => 'Bebidas', 'activo' => true]);
        $prod = Producto::create([
            'categoria_id' => $cat->id,
            'nombre' => 'Gaseosa personal',
            'precio' => 4.00,
            'disponible' => true,
        ]);
        $mesa = Mesa::create(['numero' => 1, 'codigo_qr' => 'BICO-MESA-01', 'activa' => true]);

        $this->post(route('locale.switch'), ['locale' => 'pt'])->assertRedirect();

        $this->postJson('/pedidos', [
            'mesa_id' => $mesa->id,
            'idioma' => 'pt',
            'carrito' => json_encode([['id' => $prod->id, 'cantidad' => 2]]),
            'idempotency_key' => 'i18n-pt-001',
        ])->assertCreated()
            ->assertJsonPath('mensaje', 'Pedido registrado com sucesso!');

        $pedido = Pedido::firstOrFail();
        $this->assertSame('pt', $pedido->idioma);
        $this->assertSame('pendiente', $pedido->estado);
        $this->assertDatabaseHas('pedido_detalles', [
            'pedido_id' => $pedido->id,
            'nombre_producto' => 'Gaseosa personal',
        ]);

        Event::assertDispatched(PedidoCreado::class);

        // Cocina y Admin ven UI traducida manteniendo estados internos y Reverb
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get('/cocina')
            ->assertOk()
            ->assertSee('Pollería Bico · Cozinha')
            ->assertSee('Em preparo');

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Dashboard Administrativo')
            ->assertSee('Vendas de hoje');

        $this->actingAs($admin)
            ->get(route('admin.pedidos.show', $pedido))
            ->assertOk()
            ->assertSee('Gaseosa personal')
            ->assertSee('S/ 8.00');

        $this->actingAs($admin)
            ->patch(route('admin.pedidos.estado', $pedido), ['estado' => 'listo'])
            ->assertRedirect()
            ->assertSessionHas('mensaje', 'Status da Senha #1 atualizado para Pronto para retirada.');

        Event::assertDispatched(PedidoListo::class);
        Event::assertDispatched(PedidoEstadoActualizado::class);

        // Llamador sigue funcionando intacto
        $this->get('/llamador')->assertOk();
        $this->getJson('/llamador/listos')
            ->assertOk()
            ->assertJsonFragment(['id' => $pedido->id, 'numero_turno' => 1]);
    }

    public function test_mensajes_de_validacion_y_autenticacion_se_traducen(): void
    {
        $this->post(route('locale.switch'), ['locale' => 'en'])->assertRedirect();

        $this->post('/login', [
            'email' => 'noexiste@polleriabico.com',
            'password' => 'WrongPass123',
        ])->assertSessionHasErrors([
            'email' => 'The entered credentials are incorrect.',
        ]);

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)
            ->post(route('admin.categorias.store'), ['nombre' => ''])
            ->assertSessionHasErrors([
                'nombre' => 'The category name is required.',
            ]);
    }
}
