<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Facades\Image;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;

class BacPhotoController extends Controller
{
    // Configuration de la qualité d'image par défaut
    private $imageQuality = 80;
    private $maxFileSize = 5120; // 5MB en KB
    private $allowedMimeTypes = ['image/jpeg', 'image/png', 'image/jpg'];

    /**
     * Configure la qualité de l'image
     * 
     * @param int $quality (1-100)
     * @return \Illuminate\Http\JsonResponse
     */
    public function configureImageQuality(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'quality' => 'required|integer|min:1|max:100'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors()
            ], 422);
        }

        $this->imageQuality = $request->quality;

        return response()->json([
            'success' => true,
            'message' => 'Qualité de l\'image configurée avec succès',
            'quality' => $this->imageQuality
        ]);
    }

    /**
     * Capture et enregistre la photo d'un bac
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function captureBacPhoto(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'photo' => 'required|image|mimes:jpeg,png,jpg|max:' . $this->maxFileSize,
            'bac_id' => 'required|exists:bacs,id',
            'notes' => 'nullable|string|max:500'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur de validation',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $photo = $request->file('photo');
            $filename = 'bac_' . $request->bac_id . '_' . time() . '.jpg';
            $path = 'bac_photos/' . date('Y/m/d');

            // Créer le répertoire s'il n'existe pas
            if (!Storage::exists($path)) {
                Storage::makeDirectory($path);
            }

            // Traiter et sauvegarder l'image
            $image = Image::make($photo)
                ->encode('jpg', $this->imageQuality)
                ->orientate();

            $fullPath = $path . '/' . $filename;
            Storage::put($fullPath, $image->stream());

            // Ici, vous devriez enregistrer ces informations dans votre base de données
            // Par exemple:
            // $bacPhoto = BacPhoto::create([
            //     'bac_id' => $request->bac_id,
            //     'user_id' => auth()->id(),
            //     'path' => $fullPath,
            //     'notes' => $request->notes,
            //     'quality' => $this->imageQuality
            // ]);

            return response()->json([
                'success' => true,
                'message' => 'Photo du bac enregistrée avec succès',
                'path' => $fullPath,
                // 'photo' => $bacPhoto
            ]);

        } catch (\Exception $e) {
            Log::error('Erreur lors de l\'enregistrement de la photo: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Une erreur est survenue lors de l\'enregistrement de la photo',
                'error' => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
    }

    /**
     * Gère la nouvelle prise de photo
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function handleRetake(Request $request)
    {
        // Cette méthode est principalement une logique frontend
        // Elle peut être utilisée pour nettoyer les ressources si nécessaire
        
        $validator = Validator::make($request->all(), [
            'temporary_path' => 'nullable|string',
            'bac_id' => 'required|exists:bacs,id'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors()
            ], 422);
        }

        // Si vous avez un chemin temporaire à nettoyer
        if ($request->has('temporary_path')) {
            try {
                Storage::delete($request->temporary_path);
            } catch (\Exception $e) {
                Log::error('Erreur lors de la suppression du fichier temporaire: ' . $e->getMessage());
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Prêt pour une nouvelle prise de photo'
        ]);
    }
}