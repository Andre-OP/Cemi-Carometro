<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * Cria o administrador inicial. É seguro rodar mais de uma vez: se a
     * matrícula já existir, nada é alterado (a senha atual é preservada).
     * Troque a senha no primeiro acesso (menu "Trocar senha").
     */
    public function run(): void
    {
        User::firstOrCreate(
            ['matricula' => '211020992'],
            [
                'name' => 'Desenvolvedor',
                'email' => 'admin@cemicruzeiro.edu.br',
                'is_admin' => true,
                'password' => Hash::make('senha123'),
            ]
        );
    }
}
