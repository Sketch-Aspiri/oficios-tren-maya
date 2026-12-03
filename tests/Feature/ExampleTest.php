<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_la_raiz_lleva_a_oficios_y_pide_sesion(): void
    {
        $this->get('/')->assertRedirect(route('oficios.index'));
        $this->get(route('oficios.index'))->assertRedirect(route('login'));
    }
}
