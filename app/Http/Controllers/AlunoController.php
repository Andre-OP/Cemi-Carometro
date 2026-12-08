<?php

namespace App\Http\Controllers;
use Inertia\Inertia;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use App\Models\Estudante;
use App\Models\User;
use App\Support\CodigoVinculo;

class AlunoController extends Controller
{
    public function Index(){
      
      return Inertia::render('Verificador');
        
    }
    public function create(){
      return Inertia::render('cadastroEstudante');
    }

    public function store(Request $request)
    {
      $request->merge($this->normalizeStudentData($request->only(['nome', 'matricula', 'turma', 'serie'])));
      $data = $request->validate($this->studentRules(), $this->studentMessages());
      $senha = Str::random(8);
      [$usuario, $estudante] = $this->createStudentAccount($data, $senha);

      return back()->with([
            'success'     => true,
            'credenciais' => [
                'email' => $usuario->email,
                'senha' => $senha,
                // Código que o responsável usa em /register para vincular a própria conta ao aluno.
                'codigo' => CodigoVinculo::formatar($estudante->codigo_vinculo),
            ],
        ]);

    }

    public function importCsv(Request $request)
    {
        $request->validate([
            'arquivo' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
        ]);

        $stream = fopen($request->file('arquivo')->getRealPath(), 'rb');
        if ($stream === false) {
            throw new \RuntimeException('Não foi possível ler o arquivo enviado.');
        }

        $headerLine = fgets($stream);
        if ($headerLine === false) {
            fclose($stream);
            return back()->withErrors(['arquivo' => 'A planilha está vazia. Envie um CSV com cabeçalho.']);
        }

        $commaHeader = str_getcsv($headerLine, ',');
        $semicolonHeader = str_getcsv($headerLine, ';');
        $delimiter = count($semicolonHeader) > count($commaHeader) ? ';' : ',';
        rewind($stream);
        $headers = fgetcsv($stream, 0, $delimiter, '"', '\\');
        $headers = array_map(
            fn ($header) => strtolower(trim((string) $header, " \t\n\r\0\x0B\xEF\xBB\xBF")),
            $headers ?: []
        );

        $expectedHeaders = ['nome', 'matricula', 'serie', 'turma'];
        if ($headers !== $expectedHeaders) {
            fclose($stream);
            return back()->withErrors([
                'arquivo' => 'O cabeçalho deve conter exatamente: nome, matricula, serie, turma.',
            ]);
        }

        $rows = [];
        $linha = 1;
        while (($row = fgetcsv($stream, 0, $delimiter, '"', '\\')) !== false) {
            $linha++;
            if ($row === [null] || (count($row) === 1 && trim((string) $row[0]) === '')) {
                continue;
            }

            if (count($rows) === 500) {
                fclose($stream);
                return back()->withErrors(['arquivo' => 'O limite é de 500 estudantes por importação.']);
            }

            $rows[] = ['linha' => $linha, 'row' => $row];
        }
        fclose($stream);

        $importados = 0;
        $credenciais = [];
        $falhas = [];

        foreach ($rows as ['linha' => $linha, 'row' => $row]) {
            if (count($row) !== count($headers)) {
                $falhas[] = ['linha' => $linha, 'erros' => ['A quantidade de colunas não corresponde ao cabeçalho.']];
                continue;
            }

            $data = $this->normalizeStudentData(array_combine($headers, $row));
            $validator = Validator::make($data, $this->studentRules(), $this->studentMessages());
            if ($validator->fails()) {
                $falhas[] = ['linha' => $linha, 'erros' => array_values($validator->errors()->all())];
                continue;
            }

            $senha = Str::random(8);
            [$usuario, $estudante] = $this->createStudentAccount($validator->validated(), $senha);
            $importados++;
            $credenciais[] = [
                'nome' => $usuario->name,
                'matricula' => $usuario->matricula,
                'email' => $usuario->email,
                'senha' => $senha,
                'codigo' => CodigoVinculo::formatar($estudante->codigo_vinculo),
            ];
        }

        return back()->with([
            'importacao' => [
                'importados' => $importados,
                'falhas' => count($falhas),
            ],
            'errosImportacao' => array_slice($falhas, 0, 100),
            'credenciaisImportacao' => $credenciais,
        ]);
    }

    private function studentRules(): array
    {
        return [
            'nome' => ['required', 'string', 'max:255', 'regex:/^[\pL\pM][\pL\pM\s.\'-]*$/u'],
            'matricula' => [
                'required',
                'string',
                'regex:/^\d{1,10}$/',
                'unique:estudantes,matricula',
                'unique:users,matricula',
            ],
            'serie' => ['required', 'in:1,2,3'],
            'turma' => ['required', 'regex:/^[A-Z]$/'],
        ];
    }

    private function studentMessages(): array
    {
        return [
            'nome.required' => 'Informe o nome do estudante.',
            'nome.regex' => 'O nome deve conter apenas letras, espaços, pontos, apóstrofos ou hífens.',
            'nome.max' => 'O nome deve ter no máximo 255 caracteres.',
            'matricula.required' => 'Informe a matrícula.',
            'matricula.regex' => 'A matrícula deve conter de 1 a 10 números.',
            'matricula.unique' => 'Esta matrícula já está cadastrada.',
            'serie.required' => 'Informe a série.',
            'serie.in' => 'A série deve ser 1, 2 ou 3.',
            'turma.required' => 'Informe a turma.',
            'turma.regex' => 'A turma deve ser uma única letra.',
        ];
    }

    private function normalizeStudentData(array $data): array
    {
        if (isset($data['nome']) && is_string($data['nome'])) {
            $data['nome'] = Str::squish($data['nome']);
        }

        if (isset($data['matricula']) && is_string($data['matricula'])) {
            $data['matricula'] = trim($data['matricula']);
        }

        if (isset($data['serie']) && is_string($data['serie'])) {
            $data['serie'] = trim($data['serie']);
        }

        if (isset($data['turma']) && is_string($data['turma'])) {
            $data['turma'] = Str::upper(trim($data['turma']));
        }

        return $data;
    }

    /**
     * Cria o estudante (que já nasce com o código de vínculo) e a conta de acesso dele.
     *
     * @return array{0: User, 1: Estudante}
     */
    private function createStudentAccount(array $data, string $password): array
    {
        return DB::transaction(function () use ($data, $password) {
            $estudante = Estudante::create($data);

            $usuario = User::create([
                'name' => $estudante->nome,
                'matricula' => $estudante->matricula,
                'email' => $estudante->matricula.'@cemicruzeiro.edu.br',
                'password' => Hash::make($password),
                'estudante_id' => $estudante->id,
            ]);

            return [$usuario, $estudante];
        });
    }
}
