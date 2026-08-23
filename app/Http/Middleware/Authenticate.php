<?php

namespace App\Http\Middleware;

use Illuminate\Auth\Middleware\Authenticate as Middleware;
use Illuminate\Http\Request;

class Authenticate extends Middleware
{
    /**
     * Get the path the user should be redirected to when they are not authenticated.
     *
     * This sandbox is API-only (no web login view), so we never redirect —
     * always fall through to Laravel's default JSON 401 response.
     */
    protected function redirectTo(Request $request): ?string
    {
        return null;
    }
}
