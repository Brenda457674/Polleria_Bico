<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_la_raiz_redirige_a_cliente(): void
    {
        $response = $this->get('/');

        $response->assertRedirect(route('cliente.index'));
    }
}
