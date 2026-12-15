<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Inertia\Inertia;

class LoginController extends Controller
{
    public function showLoginForm(Request $request)
    {
        if (session('auth_logged_in')) {
            return redirect('/dashboard');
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

                    return redirect()->intended('/dashboard');
                }
            }
        }

        return Inertia::render('LoginPage');
    }

    public function login(Request $request)
    {
        $request->validate([
            'login' => 'required|string',
            'password' => 'required|string',
            'remember' => 'boolean',
        ]);

        $user = User::where('login', $request->login)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            return back()->withErrors([
                'login' => 'Identifiants incorrects.',
            ]);
        }

        // Protection contre la fixation de session.
        $request->session()->regenerate();

        $this->hydrateSession($request, $user);

        if ($request->boolean('remember')) {
            $token = Str::random(60);
            $user->forceFill(['remember_token' => $token])->save();
            cookie()->queue(cookie()->forever('remember_parc', "{$user->id}|{$token}"));
            cookie()->queue(cookie()->forever('remember_login', $user->login));
        } else {
            cookie()->queue(cookie()->forget('remember_parc'));
            cookie()->queue(cookie()->forget('remember_login'));
        }

        return redirect()->intended('/dashboard');
    }

    public function logout(Request $request)
    {
        // Invalide le jeton « se souvenir de moi » côté base : un cookie volé
        // ne doit plus permettre de se reconnecter après déconnexion.
        if ($userId = $request->session()->get('auth_id')) {
            User::whereKey($userId)->update(['remember_token' => null]);
        }

        $request->session()->forget([
            'auth_logged_in',
            'auth_user',
            'auth_login',
            'auth_email',
            'auth_role',
            'auth_id',
        ]);
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        cookie()->queue(cookie()->forget('remember_parc'));
        cookie()->queue(cookie()->forget('auth_role'));
        cookie()->queue(cookie()->forget('remember_login'));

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
}
