<?php

use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        api: __DIR__.'/../routes/api.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->throttleApi('60,1');
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->render(function (AuthenticationException $e, Request $request) {
            return response()->json([
                'status' => 'error',
                'code' => 401,
                'error_code' => 'UNAUTHENTICATED',
                'message' => 'Token autentikasi tidak valid atau tidak ditemukan.',
                'timestamp' => now('Asia/Makassar')->toIso8601String(),
            ], 401);
        });

        $exceptions->render(function (AccessDeniedHttpException $e, Request $request) {
            return response()->json([
                'status' => 'error',
                'code' => 403,
                'error_code' => 'FORBIDDEN',
                'message' => 'Anda tidak memiliki hak akses untuk operasi ini.',
                'timestamp' => now('Asia/Makassar')->toIso8601String(),
            ], 403);
        });

        $exceptions->render(function (NotFoundHttpException $e, Request $request) {
            return response()->json([
                'status' => 'error',
                'code' => 404,
                'error_code' => 'STUDENT_BILL_NOT_FOUND',
                'message' => 'Resource atau data tagihan yang diminta tidak ditemukan.',
                'timestamp' => now('Asia/Makassar')->toIso8601String(),
            ], 404);
        });

        $exceptions->render(function (ValidationException $e, Request $request) {
            $errors = [];
            foreach ($e->errors() as $field => $messages) {
                foreach ($messages as $message) {
                    $errors[] = ['field' => $field, 'detail' => $message];
                }
            }
            return response()->json([
                'status' => 'error',
                'code' => 422,
                'error_code' => 'VALIDATION_ERROR',
                'message' => 'Data yang dikirim tidak memenuhi aturan validasi.',
                'errors' => $errors,
                'timestamp' => now('Asia/Makassar')->toIso8601String(),
            ], 422);
        });

        $exceptions->render(function (TooManyRequestsHttpException $e, Request $request) {
            return response()->json([
                'status' => 'error',
                'code' => 429,
                'error_code' => 'RATE_LIMIT_EXCEEDED',
                'message' => 'Batas maksimum permintaan terlampaui. Silakan coba beberapa saat lagi.',
                'timestamp' => now('Asia/Makassar')->toIso8601String(),
            ], 429);
        });

        $exceptions->render(function (Throwable $e, Request $request) {
            if ($request->is('api/*')) {
                Log::error('Unhandled API Error', [
                    'message' => $e->getMessage(),
                    'url' => $request->fullUrl(),
                ]);
                return response()->json([
                    'status' => 'error',
                    'code' => 500,
                    'error_code' => 'INTERNAL_SERVER_ERROR',
                    'message' => 'Terjadi kesalahan internal pada server.',
                    'timestamp' => now('Asia/Makassar')->toIso8601String(),
                ], 500);
            }
        });
    })->create();
