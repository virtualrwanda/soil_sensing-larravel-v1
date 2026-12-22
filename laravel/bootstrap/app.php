<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->web(append: [\App\Http\Middleware\PrivatePageHeaders::class]);
        if (getenv('VERCEL')) { $middleware->trustProxies(at: '*'); }
        //
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $e, \Illuminate\Http\Request $request) {
            if ($e->getStatusCode() === 419 && $request->isMethod('post') && $request->is('login', 'register') && !$request->expectsJson()) {
                return redirect('/'.($request->is('register')?'register':'login').'?expired=1')->withHeaders(['Cache-Control'=>'private, no-store']);
            }
        });
        //
    })->create();
