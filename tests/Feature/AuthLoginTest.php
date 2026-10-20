<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthLoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_log_in_with_matricula(): void
    {
        $user = User::create([
            'name' => 'Responsável',
            'matricula' => '123456',
            'email' => 'responsavel@example.com',
            'password' => 'password',
        ]);

        $response = $this->post('/login', [
            'identifier' => $user->matricula,
            'password' => 'password',
        ]);

        $response->assertRedirect('/');
        $this->assertAuthenticatedAs($user);
    }

    public function test_user_can_log_in_with_email(): void
    {
        $user = User::create([
            'name' => 'Responsável',
            'matricula' => '123456',
            'email' => 'responsavel@example.com',
            'password' => 'password',
        ]);

        $response = $this->post('/login', [
            'identifier' => $user->email,
            'password' => 'password',
        ]);

        $response->assertRedirect('/');
        $this->assertAuthenticatedAs($user);
    }
}
