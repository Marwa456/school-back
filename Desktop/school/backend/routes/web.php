<?php

use Illuminate\Support\Facades\Route;

// Ne gardez que la route par défaut pour le navigateur
Route::get('/', function () {
    return view('welcome');
});

// ❌ SUPPRIMEZ TOUT LE RESTE ICI (le bloc Route::prefix('api') n'a rien à faire ici)