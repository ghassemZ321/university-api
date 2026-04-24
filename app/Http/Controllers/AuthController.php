<?php

namespace App\Http\Controllers;

use App\Models\Etudiant;
use App\Models\Utilisateur;
use App\Services\OtpService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function __construct(private readonly OtpService $otpService) {}

 public function inscription(Request $request): JsonResponse
{
    $request->validate([
        'nni'          => 'required|string',
        'matricule'    => 'required|string',
        'email'        => 'required|email|unique:utilisateurs,email',
        'mot_de_passe' => 'required|string|min:8|confirmed',
        'filiere_id'   => 'required|integer|exists:filieres,id',
        'niveau_id'    => 'required|integer|exists:niveaux,id',
    ]);

    // Vérifier que l'étudiant est bien enregistré à l'ISCAE
    $etudiant = \App\Models\Etudiant::where('nni', $request->nni)
        ->where('matricule', $request->matricule)
        ->first();

    if (!$etudiant) {
        return response()->json([
            'message' => 'Données invalides.',
            'erreurs' => [
                'nni' => ['Vous n\'êtes pas enregistré à l\'ISCAE. Contactez l\'administration.']
            ]
        ], 422);
    }

    // Vérifier que l'étudiant n'a pas déjà un compte
    if ($etudiant->utilisateur_id) {
        return response()->json([
            'message' => 'Données invalides.',
            'erreurs' => [
                'matricule' => ['Un compte existe déjà pour cet étudiant.']
            ]
        ], 422);
    }

    // Créer le compte utilisateur
    $utilisateur = \App\Models\Utilisateur::create([
        'email'        => $request->email,
        'mot_de_passe' => \Illuminate\Support\Facades\Hash::make($request->mot_de_passe),
        'role'         => 'etudiant',
        'matricule'    => $request->matricule,
        'statut'       => 'inactif',
    ]);

    // Lier l'étudiant au compte créé
    $etudiant->update(['utilisateur_id' => $utilisateur->id]);

    // Générer OTP
    $this->otpService->generer($utilisateur);

    return response()->json([
        'message' => 'Inscription réussie. Vérifiez votre email pour le code OTP.',
    ], 201);
}

    public function genererOtp(Request $request): JsonResponse
    {
        $request->validate([
            'email' => 'required|email|exists:utilisateurs,email',
        ]);

        $utilisateur = Utilisateur::where('email', $request->email)->firstOrFail();

        if ($utilisateur->isActif()) {
            return response()->json(['message' => 'Compte déjà actif.'], 422);
        }

        $this->otpService->generer($utilisateur);

        return response()->json(['message' => 'Code OTP envoyé à votre email.']);
    }

    public function verifierOtp(Request $request): JsonResponse
    {
        $request->validate([
            'email'    => 'required|email|exists:utilisateurs,email',
            'code_otp' => 'required|string|size:6|regex:/^\d{6}$/',
        ]);

        $utilisateur = Utilisateur::where('email', $request->email)->firstOrFail();

        try {
            $this->otpService->verifier($utilisateur, $request->code_otp);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        $token = $utilisateur->createToken('auth_token')->plainTextToken;

        return response()->json([
            'message'      => 'Compte activé avec succès.',
            'access_token' => $token,
            'token_type'   => 'Bearer',
            'utilisateur'  => $utilisateur->load('etudiant'),
        ]);
    }

    public function connexion(Request $request): JsonResponse
    {
        if ($request->has('email')) {
            $request->validate([
                'email'        => 'required|email',
                'mot_de_passe' => 'required|string',
            ]);
            $utilisateur = Utilisateur::where('email', $request->email)->first();
        }  else {
    $request->validate([
        'matricule'    => 'required|string',
        'mot_de_passe' => 'required|string',
    ]);
    $utilisateur = Utilisateur::where('matricule', $request->matricule)->first();
}

// DEBUG TEMPORAIRE
if ($utilisateur) {
    \Log::info('User found: ' . $utilisateur->email);
    \Log::info('Hash check: ' . (Hash::check($request->mot_de_passe, $utilisateur->mot_de_passe) ? 'true' : 'false'));
    \Log::info('Password input: ' . $request->mot_de_passe);
}

if (!$utilisateur || !Hash::check($request->mot_de_passe, $utilisateur->mot_de_passe)) {
            throw ValidationException::withMessages([
                'credentials' => ['Identifiants incorrects.'],
            ]);
        }

        if (!$utilisateur->isActif()) {
            return response()->json([
                'message' => 'Compte inactif. Veuillez vérifier votre OTP.',
            ], 403);
        }

        $utilisateur->tokens()->delete();
        $token = $utilisateur->createToken('auth_token')->plainTextToken;

        return response()->json([
            'access_token' => $token,
            'token_type'   => 'Bearer',
            'utilisateur'  => $utilisateur->load('etudiant.filiere', 'etudiant.niveau'),
        ]);
    }

    public function deconnexion(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();
        return response()->json(['message' => 'Déconnexion réussie.']);
    }

    public function moi(Request $request): JsonResponse
    {
        return response()->json(
            $request->user()->load('etudiant.filiere.departement', 'etudiant.niveau')
        );
    }
}