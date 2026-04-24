<?php

namespace App\Http\Controllers;

use App\Models\Etudiant;
use App\Services\TranscriptService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TranscriptController extends Controller
{
    public function __construct(private readonly TranscriptService $transcripts) {}

    public function show(Request $request, Etudiant $etudiant): JsonResponse
    {
        $utilisateur = $request->user();

        if ($utilisateur->isEtudiant() &&
            $utilisateur->etudiant->id !== $etudiant->id) {
            return response()->json(['message' => 'Accès refusé.'], 403);
        }

        $request->validate([
            'annee_academique' => 'required|string|regex:/^\d{4}-\d{4}$/',
        ]);

        return response()->json(
            $this->transcripts->generer($etudiant, $request->annee_academique)
        );
    }
}