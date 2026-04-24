<?php

namespace App\Http\Controllers;

use App\Models\Note;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NoteController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $utilisateur = $request->user();

        $query = Note::with(['etudiant.utilisateur', 'matiere.semestre']);

        if ($utilisateur->isEtudiant()) {
            $query->where('etudiant_id', $utilisateur->etudiant->id);
        } elseif ($request->has('etudiant_id')) {
            $query->where('etudiant_id', $request->etudiant_id);
        }

        if ($request->has('semestre_id')) {
            $query->whereHas('matiere', fn($q) => $q->where('semestre_id', $request->semestre_id));
        }

        return response()->json($query->orderBy('matiere_id')->get());
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'etudiant_id'      => 'required|integer|exists:etudiants,id',
            'matiere_id'       => 'required|integer|exists:matieres,id',
            'note'             => 'required|numeric|min:0|max:20',
            'type_note'        => 'required|in:devoir,examen,rattrapage',
            'annee_academique' => 'required|string',
        ]);

        $note = Note::updateOrCreate(
            [
                'etudiant_id'      => $request->etudiant_id,
                'matiere_id'       => $request->matiere_id,
                'type_note'        => $request->type_note,
                'annee_academique' => $request->annee_academique,
            ],
            ['note' => $request->note]
        );

        return response()->json($note->load(['etudiant.utilisateur', 'matiere.semestre']), 201);
    }

    public function update(Request $request, Note $note): JsonResponse
    {
        $request->validate([
            'note'      => 'required|numeric|min:0|max:20',
            'type_note' => 'sometimes|in:devoir,examen,rattrapage',
        ]);

        $note->update($request->only(['note', 'type_note']));

        return response()->json($note->load(['etudiant', 'matiere']));
    }
}