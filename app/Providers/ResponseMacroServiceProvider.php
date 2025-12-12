<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Response;

class ResponseMacroServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        Response::macro('error', function (string $message, int $code) {
            return Response::json([
                'status' => false,
                'code' => $code,
                'message' => $message,
                'data' => [],
            ], $code);
        });

        Response::macro('error_server', function () {
            return Response::json([
                'status' => false,
                'code' => 500,
                'message' => 'Internal Server Error',
                'data' => [],
            ], 500);
        });

        Response::macro('error_unauthenticated', function () {
            return Response::json([
                'status' => false,
                'code' => 401,
                'message' => 'Unauthenticated',
                'data' => [],
            ], 401);
        });

        Response::macro('success', function (string $message, int $code, $data = []) {
            return Response::json([
                'status' => true,
                'code' => $code,
                'message' => $message,
                'data' => $data,
            ], $code);
        });
    }
}
