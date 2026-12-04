<?php

namespace App\Exceptions;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Throwable;

class Handler extends ExceptionHandler
{
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    public function register(): void
    {
        $this->reportable(function (Throwable $e) {
            //
        });

        $this->renderable(function (Throwable $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return $this->renderApiException($e);
            }

            return null;
        });
    }

    protected function renderApiException(Throwable $e)
    {
        if ($e instanceof ValidationException) {
            return response()->json([
                'exito' => false,
                'mensaje' => 'Error de validación en los datos enviados.',
                'errores' => $e->errors(),
            ], 422);
        }

        if ($e instanceof AuthenticationException) {
            return response()->json([
                'exito' => false,
                'mensaje' => 'No autenticado. Proporcione un token de acceso válido.',
            ], 401);
        }

        if ($e instanceof ModelNotFoundException || $e instanceof NotFoundHttpException) {
            return response()->json([
                'exito' => false,
                'mensaje' => 'Recurso o endpoint solicitado no encontrado.',
            ], 404);
        }

        if ($e instanceof MethodNotAllowedHttpException) {
            return response()->json([
                'exito' => false,
                'mensaje' => 'Método HTTP no permitido para este endpoint.',
            ], 405);
        }

        if ($e instanceof TooManyRequestsHttpException) {
            return response()->json([
                'exito' => false,
                'mensaje' => 'Demasiadas peticiones. Por favor intente nuevamente en unos segundos.',
            ], 429);
        }

        if ($e instanceof QueryException) {
            Log::error('Error de base de datos en API', [
                'code' => $e->getCode(),
                'message' => $e->getMessage(),
            ]);

            if ((string) $e->getCode() === '23000') {
                return response()->json([
                    'exito' => false,
                    'mensaje' => 'Conflicto de integridad de datos: el registro está vinculado o duplicado.',
                ], 409);
            }

            return response()->json([
                'exito' => false,
                'mensaje' => 'Error controlado al procesar la operación en la base de datos.',
            ], 500);
        }

        Log::error('Error inesperado en API', [
            'exception' => get_class($e),
            'message' => $e->getMessage(),
        ]);

        return response()->json([
            'exito' => false,
            'mensaje' => 'Ocurrió un error interno en el servidor. Intente nuevamente más tarde.',
        ], 500);
    }
}
