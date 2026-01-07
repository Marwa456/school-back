<?php

namespace App\Http\Controllers;use Illuminate\Http\Request;
use App\Models\Document;
use Illuminate\Support\Facades\Storage;

class DocumentController extends Controller
{
    public function upload(Request $request)
    {
        try {
            // 1. Validation des données envoyées par Android
            $request->validate([
                'document' => 'required|image|mimes:jpeg,png,jpg|max:5120', // Max 5MB
                'type' => 'required|string', // ex: "bac" ou "cin"
            ]);

            if ($request->hasFile('document')) {
                $file = $request->file('document');
                
                // 2. Créer un nom unique pour le fichier
                $fileName = time() . '_' . $file->getClientOriginalName();
                
                // 3. Sauvegarder physiquement le fichier dans storage/app/public/documents
                $path = $file->storeAs('documents', $fileName, 'public');

                // 4. Enregistrer les infos dans la table 'documents'
                $document = Document::create([
                    'user_id' => $request->user()->id, // Récupère l'ID de l'utilisateur connecté
                    'type' => $request->type,
                    'file_path' => $path,
                    'status' => 'en_attente', // Statut par défaut selon votre migration
                    'ocr_data' => null,
                ]);

                return response()->json([
                    'status' => 'success',
                    'message' => 'Document uploadé et enregistré avec succès',
                    'document' => $document
                ], 201);
            }

            return response()->json(['message' => 'Aucun fichier reçu'], 400);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Erreur lors de l\'upload: ' + $e->getMessage()
            ], 500);
        }
    }

    // Fonction pour récupérer les situations (utilisée dans MainActivity)
    public function getSituations(Request $request)
    {
        $documents = Document::where('user_id', $request->user()->id)->get();
        return response()->json(['documents' => $documents]);
    }
}