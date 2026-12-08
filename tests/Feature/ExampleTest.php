<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * A tela inicial exige login: visitante é enviado para /login.
     * (O teste original esperava 200, mas "/" fica atrás do middleware "auth".)
     */
    public function test_guest_is_redirected_from_home_to_login(): void
    {
        $response = $this->get('/');

        $response->assertRedirect('/login');
    }
}
