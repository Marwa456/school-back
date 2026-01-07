<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class WaitingScreenController extends Controller
{
    /**
     * Vérifie si l'utilisateur a été approuvé par un distributeur
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function getWaitingScreen(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = Auth::user();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Utilisateur non authentifié'
            ], 401);
        }

        // Vérifier si l'utilisateur a un distributeur associé
        if ($user->distributeur_id) {
            $distributor = User::find($user->distributeur_id);
            
            return response()->json([
                'success' => true,
                'is_approved' => true,
                'message' => 'Utilisateur approuvé',
                'distributor' => [
                    'id' => $distributor->id,
                    'name' => $distributor->name,
                    'email' => $distributor->email
                ]
            ]);
        }

        // Si pas encore de distributeur
        return response()->json([
            'success' => true,
            'is_approved' => false,
            'message' => 'En attente de validation par un distributeur',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'created_at' => $user->created_at->format('Y-m-d H:i:s')
            ]
        ]);
    }
}