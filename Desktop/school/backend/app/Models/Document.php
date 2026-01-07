<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Document extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id', 
        'type', 
        'document_type',
        'file_path', 
        'status', 
        'ocr_data',
        'ocr_results',
        'analysis_progress',
        'validation_notes',
        'is_approved',
        'rejection_reasons',
        'raison_rejet'
    ];

    protected $casts = [
        'ocr_results' => 'array',
        'validation_notes' => 'array',
        'is_approved' => 'boolean'
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}