<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
// Supprimez ou commentez ces lignes :
// use App\Notifications\VerifyEmailNotification;
// use Illuminate\Contracts\Auth\MustVerifyEmail;

// 1. SUPPRIMEZ "implements MustVerifyEmail"
class User extends Authenticatable 
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'phone',            // 2. AJOUTEZ 'phone' ICI
        'distributeur_id'
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
    ];

    // ... gardez vos relations (documents, situations, etc.) ...

    // 3. SUPPRIMEZ OU COMMENTEZ cette fonction qui tente d'envoyer un mail
    /*
    public function sendEmailVerificationNotification()
    {
        $this->notify(new VerifyEmailNotification());
    }
    */
}