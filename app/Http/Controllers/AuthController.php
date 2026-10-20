<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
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

    public function storeRegister(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'matricula' => ['required', 'string', 'max:255', 'unique:users,matricula'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users']
        ]);

        $user = User::create([
            'name' => $data['name'],
            'matricula' => $data['matricula'],
            'email'=> $data['email'],
            'password' => Hash::make($data['password']),
            'is_admin' => false,
        ]);

        auth()->login($user);
        $request->session()->regenerate();

        return redirect()->intended('/');
    }
}