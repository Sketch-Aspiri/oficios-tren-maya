<?php

namespace Tests\Feature\Auth;

use Tests\TestCase;

class RegistrationTest extends TestCase
{
    // Las cuentas las crea el portal; no hay registro publico.
    public function test_no_existe_registro_publico(): void
    {
        $this->get('/register')->assertNotFound();
        $this->post('/register', ['email' => 'a@b.c'])->assertNotFound();
    }
}
