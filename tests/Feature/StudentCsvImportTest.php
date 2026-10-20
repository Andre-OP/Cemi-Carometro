<?php

namespace Tests\Feature;

use App\Models\Estudante;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class StudentCsvImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_csv_import_normalizes_fields_and_skips_invalid_rows(): void
    {
        $file = UploadedFile::fake()->createWithContent(
            'estudantes.csv',
            "nome,matricula,serie,turma\n  Maria   da Silva  ,001234,1,b\nNome123,002345,2,A\n"
        );

        $response = $this->post('/estudantes/cadastro/csv', ['arquivo' => $file]);

        $response->assertRedirect();
        $response->assertSessionHas('importacao', ['importados' => 1, 'falhas' => 1]);
        $this->assertDatabaseHas('estudantes', [
            'nome' => 'Maria da Silva',
            'matricula' => '001234',
            'serie' => '1',
            'turma' => 'B',
        ]);
        $this->assertDatabaseMissing('estudantes', ['matricula' => '002345']);
    }

    public function test_csv_import_skips_duplicate_matriculas(): void
    {
        Estudante::create([
            'nome' => 'Estudante já cadastrado',
            'matricula' => '123456',
            'serie' => '1',
            'turma' => 'A',
        ]);
        $file = UploadedFile::fake()->createWithContent(
            'estudantes.csv',
            "nome,matricula,serie,turma\nNovo Estudante,123456,1,A\n"
        );

        $response = $this->post('/estudantes/cadastro/csv', ['arquivo' => $file]);

        $response->assertRedirect();
        $response->assertSessionHas('importacao', ['importados' => 0, 'falhas' => 1]);
        $this->assertDatabaseMissing('users', ['matricula' => '123456']);
    }
}
