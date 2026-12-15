<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        // auth.simple a déjà réhydraté la session (y compris via cookie remember).
        if ($request->session()->get('auth_role') === 'admin') {
            return $next($request);
        }

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json(['message' => 'Action non autorisée.'], 403);
        }

        return redirect('/dashboard');
    }
}
