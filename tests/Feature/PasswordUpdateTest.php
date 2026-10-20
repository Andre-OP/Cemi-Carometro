<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PasswordUpdateTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_change_password(): void
    {
        $user = User::create([
            'name' => 'Estudante',
            'matricula' => '123456',
            'email' => '123456@cemicruzeiro.edu.br',
            'password' => 'senha-temporaria',
        ]);

        $response = $this->actingAs($user)->put('/senha', [
            'current_password' => 'senha-temporaria',
            'new_password' => 'nova-senha-segura',
            'new_password_confirmation' => 'nova-senha-segura',
        ]);

        $response->assertRedirect();
        $this->assertTrue(Hash::check('nova-senha-segura', $user->fresh()->password));
    }

    public function test_password_change_requires_correct_current_password(): void
    {
        $user = User::create([
            'name' => 'Estudante',
            'matricula' => '123456',
            'email' => '123456@cemicruzeiro.edu.br',
            'password' => 'senha-temporaria',
        ]);

        $response = $this->actingAs($user)->put('/senha', [
            'current_password' => 'senha-errada',
            'new_password' => 'nova-senha-segura',
            'new_password_confirmation' => 'nova-senha-segura',
        ]);

        $response->assertSessionHasErrors('current_password');
        $this->assertTrue(Hash::check('senha-temporaria', $user->fresh()->password));
    }
}
