<?php

namespace App\Exceptions;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class Handler extends ExceptionHandler
{
    /**
     * The list of the inputs that are never flashed to the session on validation exceptions.
     *
     * @var array<int, string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    /**
     * Register the exception handling callbacks for the application.
     */
    public function register(): void
    {
        $this->reportable(function (Throwable $e) {
            //
        });
    }

    /**
     * Override the default unauthenticated response so an expired/revoked
     * Sanctum token gets a distinct, client-actionable message instead of a
     * generic 401. This mirrors the reference app's pattern of inspecting
     * the bearer token directly inside the exception handler.
     */
    protected function unauthenticated($request, AuthenticationException $exception)
    {
        $token = $request->bearerToken();

        if ($token) {
            $accessToken = PersonalAccessToken::findToken($token);

            if (!$accessToken) {
                return response()->json([
                    'message' => 'Sesi tidak dikenali. Silakan login kembali.',
                ], Response::HTTP_UNAUTHORIZED);
            }

            if ($accessToken->expires_at && $accessToken->expires_at->isPast()) {
                return response()->json([
                    'message' => 'Sesi telah kedaluwarsa. Silakan login kembali.',
                ], Response::HTTP_UNAUTHORIZED);
            }
        }

        return response()->json([
            'message' => 'Unauthenticated.',
        ], Response::HTTP_UNAUTHORIZED);
    }
}
