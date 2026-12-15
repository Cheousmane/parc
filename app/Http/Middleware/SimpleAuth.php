<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SimpleAuth
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->session()->get('auth_logged_in') && $request->session()->has('auth_id')) {
            $user = User::find($request->session()->get('auth_id'));

            if ($user) {
                // Réhydrate la session depuis la base pour que les changements
                // de rôle / nom / suppression de compte s'appliquent aussitôt.
                $this->hydrateSession($request, $user);

                return $next($request);
            }

            $this->clearSession($request);
        }

        if ($cookie = $request->cookie('remember_parc')) {
            $parts = explode('|', (string) $cookie, 2);

            if (count($parts) === 2) {
                [$id, $token] = $parts;
                $user = User::find($id);

                if ($user && is_string($user->remember_token) && $user->remember_token !== ''
                    && hash_equals($user->remember_token, $token)) {
                    $request->session()->regenerate();
                    $this->hydrateSession($request, $user);

                    return $next($request);
                }
            }
        }

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json(['message' => 'Session expirée. Veuillez vous reconnecter.'], 401);
        }

        return redirect('/login');
    }

    private function hydrateSession(Request $request, User $user): void
    {
        $request->session()->put([
            'auth_logged_in' => true,
            'auth_user' => $user->name,
            'auth_login' => $user->login,
            'auth_email' => $user->email,
            'auth_role' => $user->role,
            'auth_id' => $user->id,
        ]);
    }

    private function clearSession(Request $request): void
    {
        $request->session()->forget([
            'auth_logged_in',
            'auth_user',
            'auth_login',
            'auth_email',
            'auth_role',
            'auth_id',
        ]);
    }
}
