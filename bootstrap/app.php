<?php

use App\Http\Middleware\AssignRequestId;
use App\Http\Middleware\CaptureAttribution;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\TrustProxies;
use App\Seo\RedirectResolver;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->replace(Illuminate\Http\Middleware\TrustProxies::class, TrustProxies::class);
        $middleware->prepend(AssignRequestId::class);
        $middleware->web(append: [SecurityHeaders::class, CaptureAttribution::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Redirects are consulted only when no route or record answered the request (404), or the record
        // is archived (410), whose inbound links may be redirected manually (architecture §34).
        $exceptions->render(function (HttpException $exception, Request $request) {
            if ($request->expectsJson() || ! in_array($exception->getStatusCode(), [404, 410], true)) {
                return null;
            }

            return app(RedirectResolver::class)->respond($request);
        });
    })->create();
