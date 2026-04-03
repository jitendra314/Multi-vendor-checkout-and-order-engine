<?php

use App\Http\Middleware\EnsureIsAdmin;
use App\Http\Middleware\ForceJsonResponse;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        apiPrefix: 'api',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->api(prepend: [
            ForceJsonResponse::class,
        ]);

        $middleware->alias([
            'admin' => EnsureIsAdmin::class,
        ]);

        $middleware->statefulApi();
    })
    ->withExceptions(function (Exceptions $exceptions): void {

        $exceptions->render(function (\Illuminate\Auth\AuthenticationException $e, $request) {
            if ($request->is('api/*')) {
                return response()->json([
                    'message' => 'Unauthenticated.',
                ], 401);
            }
        });

        $exceptions->render(function (\Illuminate\Database\Eloquent\ModelNotFoundException $e, $request) {
            if ($request->is('api/*')) {

                // Convert PascalCase model name to human-readable words
                // CartItem → "Cart Item", OrderItem → "Order Item"
                $model = $e->getModel()
                    ? ucfirst(implode(' ', preg_split(
                        '/(?=[A-Z])/',
                        class_basename($e->getModel()),
                        -1,
                        PREG_SPLIT_NO_EMPTY
                    )))
                    : 'Resource';

                return response()->json([
                    'message' => "{$model} not found.",
                ], 404);
            }
        });

        // catches NotFoundHttpException wrapping ModelNotFoundException
        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\NotFoundHttpException $e, $request) {
            if ($request->is('api/*')) {
                $previous = $e->getPrevious();

                if ($previous instanceof \Illuminate\Database\Eloquent\ModelNotFoundException) {
                    $model = $previous->getModel()
                        ? ucfirst(implode(' ', preg_split(
                            '/(?=[A-Z])/',
                            class_basename($previous->getModel()),
                            -1,
                            PREG_SPLIT_NO_EMPTY
                        )))
                        : 'Resource';

                    return response()->json([
                        'message' => "{$model} not found.",
                    ], 404);
                }

                return response()->json([
                    'message' => 'The requested resource was not found.',
                ], 404);
            }
        });

        $exceptions->render(function (\Illuminate\Auth\Access\AuthorizationException $e, $request) {
            if ($request->is('api/*')) {
                return response()->json([
                    'message' => 'This action is unauthorized.',
                ], 403);
            }
        });

        $exceptions->render(function (\Illuminate\Validation\ValidationException $e, $request) {
            if ($request->is('api/*')) {
                return response()->json([
                    'message' => $e->getMessage(),
                    'errors'  => $e->errors(),
                ], 422);
            }
        });

    })->create();
