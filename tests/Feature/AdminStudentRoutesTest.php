<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminStudentRoutesTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_cannot_open_student_registration(): void
    {
        $student = User::create([
            'name' => 'Estudante',
            'matricula' => '123456',
            'email' => '123456@cemicruzeiro.edu.br',
            'password' => 'password',
            'is_admin' => false,
        ]);

        $this->actingAs($student)
            ->get('/estudantes/cadastro')
            ->assertForbidden();
    }

    public function test_admin_can_open_student_registration(): void
    {
        $admin = User::create([
            'name' => 'Administrador',
            'matricula' => '654321',
            'email' => 'admin@example.com',
            'password' => 'password',
            'is_admin' => true,
        ]);

        $this->actingAs($admin)
            ->get('/estudantes/cadastro')
            ->assertOk();
    }
}
