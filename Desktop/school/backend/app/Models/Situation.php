<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Situation extends Model
{
    protected $fillable = [
        'user_id',
        'status',
        'traite_le',
        'raison_rejet'
    ];

    protected $casts = [
        'raison_rejet' => 'array',
        'traite_le' => 'datetime'
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}