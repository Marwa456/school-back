<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Queue\InteractsWithQueue;
use App\Models\Document;
use App\Models\Situation;
use App\Models\Student;
use App\Services\OCRService;
use Illuminate\Support\Facades\Log;

class AnalyzeDocumentJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $documentId;

    public function __construct(int $documentId)
    {
        $this->documentId = $documentId;
    }

    public function handle()
    {
        try {
            $document = Document::find($this->documentId);
            if (!$document) {
                Log::error("AnalyzeDocumentJob: Document not found: {$this->documentId}");
                return;
            }

            $ocrService = new OCRService();

            // Step 1: update progress - preparing
            $document->update(['analysis_progress' => '25%']);

            // Step 2: run OCR
            $fullPath = storage_path('app/public/' . $document->file_path);
            $text = $ocrService->processOCR($fullPath, $document->document_type);
            $document->update(['analysis_progress' => '50%']);

            // Step 3: extract structured data and validate
            $analysis = $ocrService->extractData($text, $document->document_type);
            $validation = $ocrService->validateOCRResults($analysis, $document->document_type);

            // Save OCR results and intermediate analysis
            $ocrResult = [
                'success' => true,
                'extracted_text' => $text,
                'analysis' => $analysis,
                'validation' => $validation,
                'confidence' => $ocrService->calculateConfidence($text)
            ];

            $document->update([
                'analysis_progress' => '85%',
                'ocr_results' => $ocrResult
            ]);

            // Finalize status based on validation
            $isApproved = isset($validation['approved']) ? (bool) $validation['approved'] : false;
            $rejectionReasons = $validation['reasons'] ?? [];
            $validationNotes = $analysis['validation_checks'] ?? [];

            $document->update([
                'status' => $isApproved ? 'traite' : 'rejete',
                'is_approved' => $isApproved,
                'rejection_reasons' => $rejectionReasons ? json_encode($rejectionReasons) : null,
                'validation_notes' => $validationNotes ? json_encode($validationNotes) : null,
                'analysis_progress' => '100%'
            ]);

            if ($isApproved) {
                $pendingDocuments = Document::where('user_id', $document->user_id)
                    ->where('status', '!=', 'traite')
                    ->count();

                if ($pendingDocuments === 0) {
                    Situation::where('user_id', $document->user_id)->update([
                        'status' => 'traite',
                        'traite_le' => now()
                    ]);

                    // Generate student number (simple sequential approach)
                    $year = date('Y');
                    $sequence = Student::count() + 1;
                    $studentNumber = $year . '-' . str_pad($sequence, 5, '0', STR_PAD_LEFT);

                    Student::create([
                        'user_id' => $document->user_id,
                        'student_number' => $studentNumber,
                        'filiere' => 'Génie Informatique',
                        'rentree_date' => now()->addMonths(2)
                    ]);
                }
            }

        } catch (\Exception $e) {
            Log::error('AnalyzeDocumentJob error: ' . $e->getMessage());
            // If OCR fails, mark document accordingly
            $document = Document::find($this->documentId);
            if ($document) {
                $document->update([
                    'analysis_progress' => '100%',
                    'status' => 'rejete',
                    'is_approved' => false,
                    'rejection_reasons' => json_encode([$e->getMessage()])
                ]);
            }
        }
    }
}
