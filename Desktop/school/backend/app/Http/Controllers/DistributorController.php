<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;


class DistributorController extends Controller
{
    public function linkToDistributor(Request $request)
    {
        $request->validate([
            // Utiliser le même nom de champ que la base/migrations: 'distributeur_id'
            'distributeur_id' => 'required|exists:users,id'
        ]);

        // Récupérer l'utilisateur authentifié via le facade importé
        $user = Auth::user();

        // Make sure user is loaded and is an instance of the Eloquent User model
        if (! $user instanceof User) {
        return response()->json([
            'success' => false,
            'message' => 'Utilisateur non authentifié'
        ], 401);
        }

    $distributor = User::find($request->distributeur_id);
    
    if (!$distributor) {
        return response()->json([
            'success' => false,
            'message' => 'Distributeur non trouvé'
        ], 404);
    }

    if ($distributor->id === $user->id) {
        return response()->json([
            'success' => false,
            'message' => 'Vous ne pouvez pas vous lier à vous-même'
        ], 422);
    }

    try {
        // Utiliser le champ 'distributeur_id' présent en base
        $user->distributeur_id = $distributor->id;
        $saved = $user->save();

        if ($saved) {
            return response()->json([
                'success' => true,
                'message' => 'Distributeur lié avec succès',
                'distributor' => [
                    'id' => $distributor->id,
                    'name' => $distributor->name,
                    'email' => $distributor->email
                ]
            ]);
        }

        throw new \Exception("Échec de la sauvegarde");

    } catch (\Exception $e) {
        return response()->json([
            'success' => false,
            'message' => 'Une erreur est survenue lors de la liaison au distributeur',
            'error' => $e->getMessage()
        ], 500);
    }
}

    public function getLinkedDistributor()
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            return response()->json([
                'success' => false,
                'message' => 'Utilisateur non authentifié'
            ], 401);
        }

        if (!$user->distributeur_id) {
            return response()->json([
                'success' => false,
                'message' => 'Aucun distributeur lié'
            ], 404);
        }

        $distributor = User::find($user->distributeur_id);
        
        return response()->json([
            'success' => true,
            'distributor' => [
                'id' => $distributor->id,
                'name' => $distributor->name,
                'email' => $distributor->email
            ]
        ]);
    }

    public function unlinkDistributor()
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            return response()->json([
                'success' => false,
                'message' => 'Utilisateur non authentifié'
            ], 401);
        }

        // Utiliser assignation + save() pour rassurer l'analyseur statique
        $user->distributeur_id = null;
        $user->save();

        return response()->json([
            'success' => true,
            'message' => 'Lien avec le distributeur supprimé'
        ]);
    }
}