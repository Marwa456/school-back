<?php

namespace App\Services;

use Thiagoalessio\TesseractOCR\TesseractOCR;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class OCRService
{
    public function analyzeDocument($filePath, $documentType)
    {
        try {
            $fullPath = storage_path('app/public/' . $filePath);

            if (!file_exists($fullPath)) {
                throw new \Exception("Fichier non trouvé: " . $fullPath);
            }

            // Étape 1: exécuter l'OCR et récupérer le texte brut
            $text = $this->processOCR($fullPath, $documentType);

            // Étape 2: extraire les données structurées depuis le texte
            $analysis = $this->extractData($text, $documentType);

            // Étape 3: valider les résultats OCR
            $validation = $this->validateOCRResults($analysis, $documentType);

            return [
                'success' => true,
                'extracted_text' => $text,
                'analysis' => $analysis,
                'validation' => $validation,
                'confidence' => $this->calculateConfidence($text)
            ];

        } catch (\Exception $e) {
            Log::error("OCR Error: " . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage(),
                'extracted_text' => ''
            ];
        }
    }

    /**
     * Exécute le moteur OCR (Tesseract) et retourne le texte extrait brut.
     *
     * @param string $fullPath
     * @param string $documentType
     * @return string
     */
    public function processOCR(string $fullPath, string $documentType): string
    {
        $ocr = new TesseractOCR($fullPath);
        $ocr->lang('fra');

        switch ($documentType) {
            case 'BAC':
                $ocr->psm(6);
                break;
            case 'CIN_RECTO':
            case 'CIN_VERSO':
                $ocr->psm(7);
                break;
            default:
                $ocr->psm(3);
        }

        return $ocr->run();
    }

    /**
     * Transforme le texte brut en données structurées (mots-clés, contrôles, champs).
     * Wrapper qui réutilise l'analyse existante.
     *
     * @param string $text
     * @param string $documentType
     * @return array
     */
    public function extractData(string $text, string $documentType): array
    {
        return $this->analyzeExtractedText($text, $documentType);
    }

    /**
     * Valide les résultats de l'OCR selon des règles métiers simples.
     *
     * @param array $analysis
     * @param string $documentType
     * @return array ['approved' => bool, 'reasons' => array]
     */
    public function validateOCRResults(array $analysis, string $documentType): array
    {
        $approved = true;
        $reasons = [];

        // Vérifications communes
        if (!isset($analysis['has_text']) || !$analysis['has_text']) {
            $approved = false;
            $reasons[] = 'Aucun texte détecté';
        }

        if (isset($analysis['validation_checks'])) {
            foreach ($analysis['validation_checks'] as $check => $value) {
                if ($value === false || $value === 0) {
                    $approved = false;
                    $reasons[] = "Échec du contrôle: $check";
                }
            }
        }

        // Règles spécifiques par type
        if ($documentType === 'BAC') {
            if (empty($analysis['keywords_found'])) {
                $approved = false;
                $reasons[] = 'Mots-clés BAC non détectés';
            }
            if (isset($analysis['text_length']) && $analysis['text_length'] < 50) {
                $approved = false;
                $reasons[] = 'Texte trop court pour valider le BAC';
            }
        }

        return [
            'approved' => $approved,
            'reasons' => $reasons
        ];
    }

    private function analyzeExtractedText($text, $documentType)
    {
        $analysis = [
            'has_text' => !empty(trim($text)),
            'text_length' => strlen($text),
            'keywords_found' => [],
            'validation_checks' => []
        ];

        // Analyse selon le type de document
        switch($documentType) {
            case 'BAC':
                $analysis = $this->analyzeBacText($text, $analysis);
                break;
            case 'CIN_RECTO':
                $analysis = $this->analyzeCINRectoText($text, $analysis);
                break;
            case 'CIN_VERSO':
                $analysis = $this->analyzeCINVersoText($text, $analysis);
                break;
        }

        return $analysis;
    }

    private function analyzeBacText($text, $analysis)
    {
        $bacKeywords = ['baccalaureat', 'baccalauréat', 'république', 'ministère', 'éducation'];
        
        foreach ($bacKeywords as $keyword) {
            if (stripos($text, $keyword) !== false) {
                $analysis['keywords_found'][] = $keyword;
            }
        }

        // Validation checks
        $analysis['validation_checks']['has_bac_keyword'] = count($analysis['keywords_found']) > 0;
        $analysis['validation_checks']['sufficient_text'] = strlen($text) > 50;

        return $analysis;
    }

    private function analyzeCINRectoText($text, $analysis)
    {
        $cinKeywords = ['nationale', 'identité', 'carte', 'république'];
        
        foreach ($cinKeywords as $keyword) {
            if (stripos($text, $keyword) !== false) {
                $analysis['keywords_found'][] = $keyword;
            }
        }

        $analysis['validation_checks']['has_cin_keyword'] = count($analysis['keywords_found']) > 0;
        $analysis['validation_checks']['has_dates'] = preg_match('/\d{2}\/\d{2}\/\d{4}/', $text);

        return $analysis;
    }

    private function analyzeCINVersoText($text, $analysis)
    {
        // Logique spécifique pour le verso CIN
        $analysis['validation_checks']['has_mrz'] = preg_match('/[A-Z0-9<]{30}/', $text);
        
        return $analysis;
    }

    public function calculateConfidence($text)
    {
        $length = strlen(trim($text));
        if ($length > 200) return 'high';
        if ($length > 50) return 'medium';
        return 'low';
    }
}