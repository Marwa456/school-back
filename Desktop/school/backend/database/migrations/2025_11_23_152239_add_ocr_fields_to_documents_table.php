<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('documents', function (Blueprint $table) {
            // Ajouter d'abord nullable, puis mettre à jour les données existantes
            $table->enum('document_type', ['BAC', 'CIN_RECTO', 'CIN_VERSO', 'PASSPORT'])->nullable()->after('type');
            $table->json('ocr_results')->nullable();
            $table->string('analysis_progress')->default('0%');
            $table->text('validation_notes')->nullable();
            $table->boolean('is_approved')->default(false);
            $table->text('rejection_reasons')->nullable();
        });

        // Mettre à jour les documents existants
        \App\Models\Document::whereNull('document_type')->update(['document_type' => 'BAC']);

        // Maintenant rendre la colonne non nullable
        Schema::table('documents', function (Blueprint $table) {
            $table->enum('document_type', ['BAC', 'CIN_RECTO', 'CIN_VERSO', 'PASSPORT'])->nullable(false)->change();
        });
    }

    public function down()
    {
        Schema::table('documents', function (Blueprint $table) {
            $table->dropColumn(['document_type', 'ocr_results', 'analysis_progress', 
                              'validation_notes', 'is_approved', 'rejection_reasons']);
        });
    }
};