<?php

use App\Http\Middleware\RedirigerAnciennesAdresses;
use App\Seo\Http\Middleware\BloquerIndexation;
use App\Site\Console\ChangerMotDePasseAdmin;
use App\Site\Console\PurgerMessages;
use App\Site\Console\VerifierConfiguration;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withCommands([VerifierConfiguration::class, PurgerMessages::class, ChangerMotDePasseAdmin::class])
    ->withMiddleware(function (Middleware $middleware): void {
        // Derrière le reverse proxy du VPS : https, IP réelle des visiteurs (limite d'envoi du formulaire)
        $middleware->trustProxies(at: '*');
        // Seul le domaine d'APP_URL est accepté (en-tête Host forgé refusé ; hors local et tests)
        $middleware->trustHosts();
        // Ancienne adresse d'une page renommée (slug modifié dans l'admin) : redirection 301.
        $middleware->web(append: [RedirigerAnciennesAdresses::class, BloquerIndexation::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
