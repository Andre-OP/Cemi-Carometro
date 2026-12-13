<?php

namespace App\Providers;

use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Atrás de um túnel HTTPS (Cloudflare Tunnel, por exemplo) o app recebe HTTP puro.
        // Com APP_URL em https, os links, os arquivos e os redirecionamentos saem em https
        // quando o acesso vem pelo endereço público. O acesso local em http://localhost
        // continua gerando links http.
        $appUrl = (string) config('app.url');

        if (str_starts_with($appUrl, 'https://')
            && request()->getHost() === parse_url($appUrl, PHP_URL_HOST)) {
            URL::forceScheme('https');
        }
    }
}
