<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Document;
use Illuminate\Support\Facades\Auth;

class SituationController extends Controller{
    /**
     * Retourne la liste des documents et leur statut pour l'utilisateur connecté.
     * Utilisé par l'application Android pour afficher les icônes (V vert, X rouge, etc.)
     */
    public function getSituations(Request $request)
    {
        $userId = Auth::id();

        // Récupérer tous les documents de l'utilisateur
        $documents = Document::where('user_id', $userId)
            ->select('type', 'status', 'raison_rejet')
            ->get();

        return response()->json([
            'status' => 'success',
            'documents' => $documents
        ]);
    }

    /**
     * Vérification globale de la situation (pour l'écran de suivi détaillé)
     */
    public function checkSituation(Request $request)
    {
        $userId = Auth::id();
        
        // On peut ajouter ici une logique plus complexe (ex: si tous les docs sont validés)
        $documents = Document::where('user_id', $userId)->get();
        
        return response()->json([
            'user_id' => $userId,
            'is_complete' => $documents->where('status', 'traite')->count() >= 2,
            'documents' => $documents
        ]);
    }
}