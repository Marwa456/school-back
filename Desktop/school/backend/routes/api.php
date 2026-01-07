<?php

use Illuminate\Http\Request;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DocumentController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SituationController;
use App\Http\Controllers\PushSubscriptionController;
use App\Http\Controllers\DistributorController;
use App\Http\Controllers\Api\WaitingScreenController;
use App\Http\Controllers\Api\VerificationController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

// Route de test CORS - IMPORTANT: la garder en premier
Route::post('/cors-test', function(Request $request) {
    return response()->json([
        'status' => 'success',
        'message' => 'CORS fonctionne!',
        'your_data' => $request->all(),
        'timestamp' => now(),
        'server' => 'Laravel API',
        'headers' => $request->headers->all()
    ]);
});

// Route login de test
Route::post('/login-test', function(Request $request) {
    return response()->json([
        'token' => 'test-jwt-token-' . time(),
        'user' => [
            'id' => 1,
            'name' => 'Test User',
            'email' => $request->email ?: 'test@example.com'
        ],
        'message' => 'Login test réussi'
    ]);
});

Route::get('/test', function() {
    return response()->json([
        'status' => 'success',
        'message' => 'API Laravel fonctionne correctement!',
        'timestamp' => now()
    ]);
});

// =============================================
// ROUTES D'AUTHENTIFICATION (SANS MIDDLEWARE)
// =============================================

// IMPORTANT: Ces routes doivent être accessibles sans token
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// Si vous voulez aussi tester depuis la racine
Route::get('/', function() {
    return response()->json([
        'message' => 'Bienvenue sur l\'API Laravel',
        'endpoints' => [
            'GET /api/test' => 'Route de test',
            'POST /api/register' => 'Inscription',
            'POST /api/login' => 'Connexion',
            'POST /api/cors-test' => 'Test CORS'
        ]
    ]);
});

// =============================================
// ROUTES PROTÉGÉES (AVEC AUTHENTIFICATION)
// =============================================
Route::middleware(['auth:sanctum'])->group(function () {
    
    // Déconnexion
    Route::post('/logout', [AuthController::class, 'logout']);
   

    Route::put('/profile/update', [AuthController::class, 'updateProfile']);   
    Route::post('/change-password', [AuthController::class, 'changePassword']);
    // Documents
    Route::post('/documents/upload', [DocumentController::class, 'upload']);
    Route::post('/documents/{id}/reupload', [DocumentController::class, 'reupload']);
    Route::get('/situations', [DocumentController::class, 'getSituations']);
    Route::get('/documents/{id}/progress', [DocumentController::class, 'getAnalysisProgress']);
    Route::get('/student/info', [DocumentController::class, 'getStudentInfo']);
        Route::get('/situation', [SituationController::class, 'checkSituation']);
    // Situation
    Route::get('/situation', [SituationController::class, 'checkSituation']);
    Route::get('/situation/{situation}/reasons', [SituationController::class, 'getRejectionReasons']);
    Route::post('/situation/resubmit', [SituationController::class, 'handleResubmission']);
    
    // Notifications push
    Route::post('/push-subscribe', [PushSubscriptionController::class, 'update']);
    Route::post('/push-unsubscribe', [PushSubscriptionController::class, 'destroy']);
    
    // Écran d'attente
    Route::get('/waiting-status', [WaitingScreenController::class, 'getWaitingScreen']);
    
    // Vérification email
    Route::post('/email/resend', [VerificationController::class, 'resend'])
        ->name('verification.resend');
    
    // Distributeur
    Route::prefix('distributeur')->group(function () {
        Route::post('/link', [DistributorController::class, 'linkToDistributor']);
        Route::get('/linked', [DistributorController::class, 'getLinkedDistributor']);
        Route::post('/unlink', [DistributorController::class, 'unlinkDistributor']);
    });
    
    // Pour les administrateurs
    Route::middleware('admin')->group(function () {
        Route::put('/situation/{situation}/status', [SituationController::class, 'updateStatus']);
    });
});

// =============================================
// ROUTES DE VÉRIFICATION EMAIL (SPÉCIALES)
// =============================================
// Ces routes ne nécessitent pas d'authentification car elles sont pour vérifier l'email
Route::get('/email/verify/{id}/{hash}', [VerificationController::class, 'verify'])
    ->name('verification.verify');

// Route web pour la page de vérification (si nécessaire)
Route::middleware('auth')->group(function () {
    Route::get('/email/verify', function () {
        return view('auth.verify-email');
    })->name('verification.notice');
});