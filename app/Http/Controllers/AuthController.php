<?php

namespace App\Http\Controllers;

use App\Models\Estudante;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Inertia\Inertia;

class AuthController extends Controller
{
    public function create()
    {
        return Inertia::render('login');
    }

    public function editPassword()
    {
        return Inertia::render('alterarSenha');
    }

    public function updatePassword(Request $request)
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'new_password' => ['required', 'string', 'min:8', 'confirmed', 'different:current_password'],
        ], [
            'current_password.current_password' => 'A senha atual está incorreta.',
            'new_password.min' => 'A nova senha deve ter pelo menos 8 caracteres.',
            'new_password.confirmed' => 'A confirmação da nova senha não confere.',
            'new_password.different' => 'A nova senha precisa ser diferente da atual.',
        ]);

        $request->user()->update([
            'password' => $data['new_password'],
        ]);

        return back()->with('passwordUpdated', true);
    }

    public function destroy(Request $request)
    {
        auth()->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    public function store(Request $request)
    {
        $credentials = $request->validate([
            'identifier' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('matricula', $credentials['identifier'])
            ->orWhere('email', $credentials['identifier'])
            ->first();

        if ($user && Hash::check($credentials['password'], $user->password)) {
            auth()->login($user);
            $request->session()->regenerate();
            return redirect()->intended('/');
        }

        return back()->withErrors([
            'identifier' => 'Desculpe, as credenciais não batem com nossos registros, tente novamente.',
        ]);
    }

    public function createRegister()
    {
        return Inertia::render('cadastro');
    }

    /**
     * Cadastro do responsável. Para criar a conta é preciso informar a matrícula do aluno
     * e o código de vínculo que a secretaria entregou à família: sem o código, saber a
     * matrícula não basta para ver as movimentações de um aluno.
     */
    public function storeRegister(Request $request)
    {
        $request->merge([
            'email' => Str::lower(trim((string) $request->input('email'))),
            'matricula_aluno' => trim((string) $request->input('matricula_aluno')),
        ]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'matricula_aluno' => ['required', 'string', 'max:20'],
            'codigo' => ['required', 'string', 'max:20'],
        ], [
            'name.required' => 'Informe o seu nome.',
            'email.required' => 'Informe o seu e-mail.',
            'email.email' => 'Informe um e-mail válido.',
            'email.unique' => 'Já existe uma conta com este e-mail. Entre com ela e adicione o aluno em "Meus alunos".',
            'password.min' => 'A senha deve ter pelo menos 8 caracteres.',
            'password.confirmed' => 'A confirmação da senha não confere.',
            'matricula_aluno.required' => 'Informe a matrícula do aluno.',
            'codigo.required' => 'Informe o código de vínculo entregue pela secretaria.',
        ]);

        $estudante = Estudante::codigoValido($data['matricula_aluno'], $data['codigo']);

        if (! $estudante) {
            // Mesma mensagem para matrícula inexistente e código errado: não revela qual dos dois falhou.
            return back()->withErrors([
                'codigo' => 'Matrícula ou código inválidos. Confira os dados com a secretaria da escola.',
            ]);
        }

        $user = DB::transaction(function () use ($data, $estudante) {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                // O login do responsável é o e-mail; a matrícula (obrigatória e única na
                // tabela) recebe um identificador interno.
                'matricula' => User::matriculaInterna(),
                'password' => $data['password'],
                'is_admin' => false,
            ]);

            $user->estudantes()->syncWithoutDetaching([$estudante->id]);

            return $user;
        });

        auth()->login($user);
        $request->session()->regenerate();

        return redirect('/')->with('status', "Conta criada! Você já acompanha {$estudante->nome}.");
    }
}