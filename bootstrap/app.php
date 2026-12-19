<?php

use App\Http\Middleware\EnsureUserIsAdmin;
use App\Http\Middleware\ForceJsonResponse;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Sesi login (Sanctum) untuk request API dari browser
        $middleware->statefulApi();

        // Semua response /api/* dipaksa JSON (termasuk error validasi)
        $middleware->api(prepend: [
            ForceJsonResponse::class,
        ]);

        // Middleware khusus fitur Admin (cek role admin / super_admin)
        $middleware->alias([
            'admin' => EnsureUserIsAdmin::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // 404 untuk API harus JSON. Pesan dibuat umum karena dipakai semua modul API.
        $exceptions->render(function (NotFoundHttpException|ModelNotFoundException $e, Request $request) {
            if ($request->is('api/*') || $request->wantsJson()) {
                $missingModel = $e instanceof ModelNotFoundException
                    ? $e->getModel()
                    : ($e->getPrevious() instanceof ModelNotFoundException ? $e->getPrevious()->getModel() : null);

                $message = $missingModel === \App\Models\Policy::class
                    ? 'Panduan & Kebijakan tidak ditemukan.'
                    : 'Data tidak ditemukan.';

                return response()->json([
                    'status' => 'error',
                    'message' => $message,
                ], 404, [], JSON_UNESCAPED_SLASHES);
            }
        });
    })->create();
