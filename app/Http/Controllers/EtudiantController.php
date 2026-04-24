<?php

namespace App\Http\Controllers;

use App\Models\Etudiant;
use App\Models\Utilisateur;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class EtudiantController extends Controller
{
   public function index(Request $request): JsonResponse
{
    $query = Etudiant::with(['utilisateur', 'filiere', 'niveau']);

    if ($request->has('search') && $request->search) {
        $s = $request->search;
        $query->where(function($q) use ($s) {
            $q->where('matricule', 'like', "%{$s}%")
              ->orWhere('nni', 'like', "%{$s}%")
              ->orWhere('prenom', 'like', "%{$s}%")
              ->orWhere('nom', 'like', "%{$s}%");
        });
    }

    if ($request->has('niveau_id') && $request->niveau_id) {
        $query->where('niveau_id', $request->niveau_id);
    }

    $etudiants = $query->paginate(20);
    return response()->json($etudiants);
}
    public function show(Etudiant $etudiant): JsonResponse
    {
        return response()->json(
            $etudiant->load([
                'utilisateur',
                'filiere.departement',
                'niveau.semestres.matieres',
                'notes.matiere',
            ])
        );
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'nni'          => 'required|string|size:10|unique:etudiants,nni',
            'matricule'    => 'required|string|max:20|unique:utilisateurs,matricule|unique:etudiants,matricule',
            'prenom'       => 'required|string|max:100',
            'nom'          => 'required|string|max:100',
            'email'        => 'required|email|unique:utilisateurs,email',
            'mot_de_passe' => 'nullable|string|min:8',
            'filiere_id'   => 'required|integer|exists:filieres,id',
            'niveau_id'    => 'required|integer|exists:niveaux,id',
        ]);

        $utilisateur = Utilisateur::create([
            'email'        => $request->email,
            'mot_de_passe' => Hash::make($request->mot_de_passe ?? $request->matricule),
            'role'         => 'etudiant',
            'matricule'    => $request->matricule,
            'statut'       => 'actif',
        ]);

        $etudiant = Etudiant::create([
            'utilisateur_id' => $utilisateur->id,
            'nni'            => $request->nni,
            'matricule'      => $request->matricule,
            'prenom'         => $request->prenom,
            'nom'            => $request->nom,
            'filiere_id'     => $request->filiere_id,
            'niveau_id'      => $request->niveau_id,
        ]);

        return response()->json(
            $etudiant->load(['filiere', 'niveau', 'utilisateur']),
            201
        );
    }

    public function update(Request $request, Etudiant $etudiant): JsonResponse
    {
        $request->validate([
            'prenom'     => 'sometimes|string|max:100',
            'nom'        => 'sometimes|string|max:100',
            'filiere_id' => 'sometimes|integer|exists:filieres,id',
            'niveau_id'  => 'sometimes|integer|exists:niveaux,id',
            'email'      => 'sometimes|email|unique:utilisateurs,email,' . $etudiant->utilisateur_id,
        ]);

        $etudiant->update($request->only(['prenom', 'nom', 'filiere_id', 'niveau_id']));

        if ($request->filled('email') && $etudiant->utilisateur) {
            $etudiant->utilisateur->update(['email' => $request->email]);
        }

        return response()->json($etudiant->fresh(['filiere', 'niveau', 'utilisateur']));
    }

    public function destroy(Etudiant $etudiant): JsonResponse
    {
        $utilisateur = $etudiant->utilisateur;

        if ($utilisateur) {
            $utilisateur->tokens()->delete();
            $utilisateur->delete();
        } else {
            $etudiant->delete();
        }

        return response()->json(['message' => 'Étudiant supprimé avec succès.']);
    }
}