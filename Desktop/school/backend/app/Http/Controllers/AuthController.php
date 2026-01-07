<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class AuthController extends Controller
{
    // --- INSCRIPTION ---
    public function register(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'name' => 'required|string|max:255',
                'email' => 'required|string|email|max:255|unique:users',
                'password' => 'required|string|min:6',
                'phone' => 'nullable|string',
                'distributeur_id' => 'nullable|string',
            ]);

            if ($validator->fails()) {
                return response()->json(['errors' => $validator->errors()], 422);
            }

            $user = User::create([
                'name' => $request->name,
                'email' => $request->email,
                'password' => Hash::make($request->password),
                'phone' => $request->phone,
                'distributeur_id' => $request->distributeur_id,
            ]);

            $token = $user->createToken('auth_token')->plainTextToken;

            return response()->json([
                'token' => $token,
                'user' => $user,
                'message' => 'Inscription réussie'
            ], 201);

        } catch (\Exception $e) {
            return response()->json(['error' => 'Server error', 'message' => $e->getMessage()], 500);
        }
    }

    // --- CONNEXION ---
    public function login(Request $request)
    {
        try {
            $request->validate(['email' => 'required|email', 'password' => 'required']);
            $user = User::where('email', $request->email)->first();

            if (!$user || !Hash::check($request->password, $user->password)) {
                return response()->json(['error' => 'Identifiants invalides'], 401);
            }

            $token = $user->createToken('auth_token')->plainTextToken;

            return response()->json([
                'user' => $user,
                'token' => $token,
                'message' => 'Connexion réussie'
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Server error', 'message' => $e->getMessage()], 500);
        }
    }

    // --- MISE À JOUR DU PROFIL (NOUVEAU) ---
    public function updateProfile(Request $request)
    {
        try {
            $user = $request->user(); // Récupère l'utilisateur connecté via le token
            
            $validator = Validator::make($request->all(), [
                'name' => 'required|string|max:255',
                'email' => 'required|string|email|max:255|unique:users,email,' . $user->id,
                'phone' => 'nullable|string',
            ]);

            if ($validator->fails()) {
                return response()->json(['errors' => $validator->errors()], 422);
            }

            $user->update([
                'name' => $request->name,
                'email' => $request->email,
                'phone' => $request->phone,
            ]);

            return response()->json(['message' => 'Profil mis à jour avec succès', 'user' => $user]);

        } catch (\Exception $e) {
            return response()->json(['error' => 'Update failed', 'message' => $e->getMessage()], 500);
        }
    }

    // --- CHANGEMENT DE MOT DE PASSE (NOUVEAU) ---
    public function changePassword(Request $request)
    {
        try {
            $user = $request->user();
            
            $validator = Validator::make($request->all(), [
                'password' => 'required|string|min:6|confirmed',
            ]);

            if ($validator->fails()) {
                return response()->json(['errors' => $validator->errors()], 422);
            }

            $user->update([
                'password' => Hash::make($request->password),
            ]);

            return response()->json(['message' => 'Mot de passe mis à jour avec succès']);

        } catch (\Exception $e) {
            return response()->json(['error' => 'Password failed', 'message' => $e->getMessage()], 500);
        }
    }

    public function logout(Request $request)
{
    try {
        // On vérifie si l'utilisateur a un token actif
        if ($request->user() && $request->user()->currentAccessToken()) {
            $request->user()->currentAccessToken()->delete();}
        
        return response()->json([
            'message' => 'Déconnexion réussie'
        ]);
        
    } catch (\Exception $e) {
        // On renvoie un succès même si ça échoue côté serveur 
        // pour que l'app mobile puisse quand même vider le cache local
        return response()->json([
            'message' => 'Déconnexion (locale)',
            'debug' => $e->getMessage()
        ], 200); // On force un code 200 pour éviter de bloquer l'utilisateur
    }
}
}