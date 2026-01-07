<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Minimal CORS middleware used when fruitcake/laravel-cors is not installed.
 * Adds permissive CORS headers for local/dev use.
 */
class HandleCors
{
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);

        // Add permissive CORS headers (adjust for production as needed)
        $response->headers->set('Access-Control-Allow-Origin', '*');
        $response->headers->set('Access-Control-Allow-Methods', 'GET, POST, PUT, PATCH, DELETE, OPTIONS');
        $response->headers->set('Access-Control-Allow-Headers', 'Content-Type, Authorization, X-Requested-With');

        return $response;
    }
}
