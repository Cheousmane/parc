<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Inertia\Inertia;

class SettingsController extends Controller
{
    public function index(Request $request)
    {
        $user = User::find($request->session()->get('auth_id'));

        return Inertia::render('SettingsPage', [
            'account' => $user ? [
                'id' => $user->id,
                'login' => $user->login,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'created_at' => optional($user->created_at)->format('d/m/Y'),
            ] : null,
        ]);
    }

    public function updateProfile(Request $request)
    {
        $userId = $request->session()->get('auth_id');
        $user = User::find($userId);

        if (!$user) {
            return response()->json(['message' => 'Utilisateur non trouvé.'], 404);
        }

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'nullable|email|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $data = ['name' => $request->name];
        // Mise à jour email uniquement si le champ est fourni (fonctionnalité supportée par le modèle).
        if ($request->has('email')) {
            $data['email'] = $request->email ?: null;
        }

        $user->update($data);
        $request->session()->put('auth_user', $user->name);
        $request->session()->put('auth_email', $user->email);

        return response()->json([
            'message' => 'Profil mis à jour avec succès.',
            'user' => [
                'id' => $user->id,
                'login' => $user->login,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'created_at' => optional($user->created_at)->format('d/m/Y'),
            ],
        ]);
    }

    public function updatePassword(Request $request)
    {
        $userId = $request->session()->get('auth_id');
        $user = User::find($userId);

        if (!$user) {
            return response()->json(['message' => 'Utilisateur non trouvé.'], 404);
        }

        $validator = Validator::make($request->all(), [
            'current_password' => 'required|string',
            'new_password' => 'required|string|min:8',
            'confirm_password' => 'required|string|same:new_password',
        ], [
            'current_password.required' => 'Le mot de passe actuel est requis.',
            'new_password.required' => 'Le nouveau mot de passe est requis.',
            'new_password.min' => 'Le nouveau mot de passe doit contenir au moins 8 caractères.',
            'confirm_password.required' => 'La confirmation du mot de passe est requise.',
            'confirm_password.same' => 'La confirmation ne correspond pas au nouveau mot de passe.',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        if (!Hash::check($request->current_password, $user->password)) {
            return response()->json(['errors' => ['current_password' => ['Le mot de passe actuel est incorrect.']]], 422);
        }

        $user->update(['password' => Hash::make($request->new_password)]);

        // Invalide les cookies "se souvenir de moi" émis avant le changement.
        $user->forceFill(['remember_token' => null])->save();

        return response()->json(['message' => 'Mot de passe mis à jour avec succès.']);
    }
}
