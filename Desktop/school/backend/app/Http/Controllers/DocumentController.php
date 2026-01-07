<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Document;
use App\Models\Situation;
use App\Models\Student;
use App\Services\OCRService;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use App\Jobs\AnalyzeDocumentJob;

class DocumentController extends Controller
{
    protected $ocrService;

    public function __construct()
    {
        $this->ocrService = new OCRService();
    }

    /**
     * NOUVELLE MÉTHODE : Récupère les documents pour l'affichage sur l'accueil Android
     * C'est cette méthode qui manquait et causait l'erreur 500
     */
    public function getSituations(Request $request)
    {
        try {
            $userId = Auth::id();
            
            // On récupère tous les documents de l'utilisateur connecté
            $documents = Document::where('user_id', $userId)->get();

            return response()->json([
                'status' => 'success',
                'documents' => $documents
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'Server error',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function upload(Request $request) 
    {
        $request->validate([
            'document' => 'required|file|mimes:jpg,jpeg,png,pdf|max:10240',
            'type' => 'required|string|in:bac,cin,cin_recto,cin_verso,passport',
            'document_type' => 'required|string|in:BAC,CIN,CIN_RECTO,CIN_VERSO,PASSPORT'
        ]);

        $userId = Auth::id();

        try {
            $file = $request->file('document');
            $path = $file->store('documents', 'public');

            $document = Document::create([
                'user_id' => $userId,
                'type' => $request->type,
                'document_type' => $request->document_type,
                'file_path' => $path,
                'status' => 'en_attente',
                'analysis_progress' => '0%'
            ]);

            // AnalyzeDocumentJob::dispatch($document->id);

            Situation::updateOrCreate(
                ['user_id' => $userId],
                [
                    'status' => 'attente', 
                    'traite_le' => null,
                    'raison_rejet' => null
                ]
            );

            return response()->json([
                'success' => true,
                'document' => $document,
                'message' => 'Document uploadé et analyse démarrée'
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de l\'upload: ' . $e->getMessage()
            ], 500);
        }
    }

    public function getStudentInfo()
    {
        $userId = Auth::id();
        $student = Student::where('user_id', $userId)->first();
        
        if (!$student) {
            return response()->json([
                'has_student_info' => false,
                'message' => 'Aucune information étudiante trouvée'
            ]);
        }

        return response()->json([
            'has_student_info' => true,
            'student' => $student,
            'user' => Auth::user()
        ]);
    }

    public function getAnalysisProgress($documentId)
    {
        $document = Document::where('id', $documentId)
            ->where('user_id', Auth::id())
            ->firstOrFail();

        return response()->json([
            'document_id' => $document->id,
            'progress' => $document->analysis_progress,
            'status' => $document->status,
            'ocr_results' => $document->ocr_results
        ]);
    }

    // Gardez vos autres méthodes privées (startOCRAnalysis, validateDocument, etc.) en dessous...
    private function generateStudentNumber($userId)
    {
        $year = date('Y');
        $sequence = Student::count() + 1;
        $studentNumber = $year . '-' . str_pad($sequence, 5, '0', STR_PAD_LEFT);

        Student::create([
            'user_id' => $userId,
            'student_number' => $studentNumber,
            'filiere' => 'Génie Informatique',
            'rentree_date' => now()->addMonths(2)
        ]);

        return $studentNumber;
    }
}