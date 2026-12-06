<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, ...$roles): Response
    {
        if (!$request->user()) {
            return response()->json([
                'message' => 'Please login first'
            ], 401);
        }

        foreach ($roles as $role) {
            if ($request->user()->role == $role) {
                return $next($request);
            }
        }

        return response()->json(['message' => 'Access denied'], 403);
    }
}
