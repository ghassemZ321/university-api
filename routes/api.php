<?php

use App\Http\Controllers\AcademiqueController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\ExcelImportController;
use App\Http\Controllers\EtudiantController;
use App\Http\Controllers\NoteController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ReclamationController;
use App\Http\Controllers\TranscriptController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ParametreController;

// Fix redirect login
Route::get('/login', function() {
    return response()->json(['message' => 'Non authentifié.'], 401);
})->name('login');

// ════════════════════════════════════════════
// ROUTES PUBLIQUES
// ════════════════════════════════════════════

Route::get('/public/filieres', [AcademiqueController::class, 'filieres']);
Route::get('/public/niveaux',  [AcademiqueController::class, 'niveaux']);

// DEV SEULEMENT — supprimer en production
Route::get('/dev/otp', function (\Illuminate\Http\Request $request) {
    if (app()->environment('production')) abort(404);
    $utilisateur = \App\Models\Utilisateur::where('email', $request->email)->first();
    if (!$utilisateur) return response()->json(['code_otp' => null], 404);
    $otp = \App\Models\OtpVerification::where('utilisateur_id', $utilisateur->id)
        ->where('est_utilise', false)
        ->latest('id')
        ->first();
    return response()->json(['code_otp' => $otp?->code_otp]);
});

Route::post('/verifier-etudiant', function(\Illuminate\Http\Request $request) {
    $request->validate([
        'nni'        => 'required|string',
        'matricule'  => 'required|string',
        'filiere_id' => 'required|integer',
        'niveau_id'  => 'required|integer',
        'email'      => 'required|email',
    ]);

    $etudiant = \App\Models\Etudiant::where('nni', $request->nni)
        ->where('matricule', $request->matricule)
        ->first();

    if (!$etudiant) {
        return response()->json([
            'message' => 'Données invalides.',
            'erreurs' => ['nni' => ['NNI ou matricule incorrect. Contactez l\'administration.']]
        ], 422);
    }

    if ($etudiant->utilisateur_id) {
        return response()->json([
            'message' => 'Données invalides.',
            'erreurs' => ['matricule' => ['Un compte existe déjà. Connectez-vous.']]
        ], 422);
    }

    // Vérifier email
    if (strtolower(trim($etudiant->email)) !== strtolower(trim($request->email))) {
        return response()->json([
            'message' => 'Données invalides.',
            'erreurs' => ['email' => ['Cet email ne correspond pas à votre dossier. Contactez l\'administration.']]
        ], 422);
    }

    // Vérifier filière
    if ($etudiant->filiere_id != $request->filiere_id) {
        return response()->json([
            'message' => 'Données invalides.',
            'erreurs' => ['filiere_id' => ['La filière ne correspond pas à votre dossier.']]
        ], 422);
    }

    // Vérifier niveau
    if ($etudiant->niveau_id != $request->niveau_id) {
        return response()->json([
            'message' => 'Données invalides.',
            'erreurs' => ['niveau_id' => ['Le niveau ne correspond pas à votre dossier.']]
        ], 422);
    }

    return response()->json(['message' => 'Étudiant vérifié.']);
});

Route::post('/inscription', [AuthController::class, 'inscription']);
Route::post('/connexion',   [AuthController::class, 'connexion'])
     ->middleware('throttle:10,1');

Route::get('/reclamations/statut-semestres', [ParametreController::class, 'statutSemestres']);

Route::prefix('otp')->middleware('throttle:5,1')->group(function () {
    Route::post('/generer',  [AuthController::class, 'genererOtp']);
    Route::post('/verifier', [AuthController::class, 'verifierOtp']);
});

// ════════════════════════════════════════════
// ROUTES AUTHENTIFIÉES
// ════════════════════════════════════════════
Route::middleware(['auth:sanctum', 'actif'])->group(function () {

    Route::post('/deconnexion', [AuthController::class, 'deconnexion']);
    Route::get('/moi',          [AuthController::class, 'moi']);

    // Académique
    Route::get('/departements', [AcademiqueController::class, 'departements']);
    Route::get('/filieres',     [AcademiqueController::class, 'filieres']);
    Route::get('/niveaux',      [AcademiqueController::class, 'niveaux']);
    Route::get('/semestres',    [AcademiqueController::class, 'semestres']);
    Route::get('/matieres',     [AcademiqueController::class, 'matieres']);

    // Notes
    Route::get('/notes', [NoteController::class, 'index']);

    // Réclamations
    Route::get('/reclamations', [ReclamationController::class, 'index']);

    // Notifications
    Route::get('/notifications',             [NotificationController::class, 'index']);
    Route::patch('/notifications/tout-lire', [NotificationController::class, 'marquerTousLus']);
    Route::patch('/notifications/{id}/lire', [NotificationController::class, 'marquerLu']);

    // Documents
    Route::get('/documents',                        [DocumentController::class, 'index']);
    Route::get('/documents/{document}/telecharger', [DocumentController::class, 'telecharger'])
         ->name('documents.telecharger');

    // Relevé de notes
    Route::get('/etudiants/{etudiant}/releve', [TranscriptController::class, 'show']);

    // ── ÉTUDIANT SEULEMENT ──────────────────
    Route::middleware('role:etudiant')->group(function () {
        Route::post('/reclamations', [ReclamationController::class, 'store']);
    });

    // ── ADMIN SEULEMENT ─────────────────────
    Route::middleware('role:admin')->group(function () {

        Route::get('/etudiants',               [EtudiantController::class, 'index']);
        Route::post('/etudiants',              [EtudiantController::class, 'store']);
        Route::get('/etudiants/{etudiant}',    [EtudiantController::class, 'show']);
        Route::put('/etudiants/{etudiant}',    [EtudiantController::class, 'update']);
        Route::delete('/etudiants/{etudiant}', [EtudiantController::class, 'destroy']);

        Route::post('/notes',        [NoteController::class, 'store']);
        Route::put('/notes/{note}',  [NoteController::class, 'update']);
        Route::post('/import/notes', [ExcelImportController::class, 'importerNotes']);

        Route::put('/reclamations/{reclamation}', [ReclamationController::class, 'update']);

        Route::post('/documents/upload', [DocumentController::class, 'upload']);
        Route::post('/import/excel',     [ExcelImportController::class, 'etudiants']);

        Route::post('/departements',         [AcademiqueController::class, 'storeDepartement']);
        Route::post('/filieres',             [AcademiqueController::class, 'storeFiliere']);
        Route::post('/matieres',             [AcademiqueController::class, 'storeMatiere']);
        Route::put('/matieres/{matiere}',    [AcademiqueController::class, 'updateMatiere']);
        Route::delete('/matieres/{matiere}', [AcademiqueController::class, 'destroyMatiere']);

        Route::post('/reclamations/toggle-semestre/{semestre_id}', [ParametreController::class, 'toggleSemestre']);
        Route::post('/reclamations/toggle-tous',                   [ParametreController::class, 'toggleTous']);
    });

});