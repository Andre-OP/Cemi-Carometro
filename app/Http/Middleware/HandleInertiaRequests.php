<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'auth' => [
                'user' => fn () => $request->user()?->only(['name', 'is_admin']),
            ],
            'escola' => config('escola.nome'),
            'flash' => [
                // Mensagem de confirmação (ex.: "Dados do aluno atualizados.").
                'status' => fn () => $request->session()->get('status'),
                'success' => fn () => $request->session()->get('success'),
                'credenciais' => fn () => $request->session()->get('credenciais'),
                'importacao' => fn () => $request->session()->get('importacao'),
                'errosImportacao' => fn () => $request->session()->get('errosImportacao'),
                'credenciaisImportacao' => fn () => $request->session()->get('credenciaisImportacao'),
            ],
            //
        ];
    }
}
