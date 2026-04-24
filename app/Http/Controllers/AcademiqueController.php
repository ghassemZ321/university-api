<?php

namespace App\Http\Controllers;

use App\Models\Departement;
use App\Models\Filiere;
use App\Models\Matiere;
use App\Models\Niveau;
use App\Models\Semestre;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AcademiqueController extends Controller
{
    public function departements(): JsonResponse
    {
        return response()->json(Departement::with('filieres')->get());
    }

    public function storeDepartement(Request $request): JsonResponse
    {
        $request->validate([
            'nom' => 'required|string|max:150|unique:departements,nom',
        ]);
        return response()->json(Departement::create(['nom' => $request->nom]), 201);
    }

    public function filieres(Request $request): JsonResponse
    {
        return response()->json(
            Filiere::with('departement')
                ->when($request->departement_id, fn($q) =>
                    $q->where('departement_id', $request->departement_id)
                )
                ->get()
        );
    }

    public function storeFiliere(Request $request): JsonResponse
    {
        $request->validate([
            'nom'            => 'required|string|max:150',
            'departement_id' => 'required|integer|exists:departements,id',
        ]);
        return response()->json(
            Filiere::create($request->only(['nom', 'departement_id']))->load('departement'),
            201
        );
    }

    public function niveaux(): JsonResponse
    {
        return response()->json(Niveau::with('semestres')->get());
    }

public function semestres(Request $request): JsonResponse
{
    $query = Semestre::with('niveau');
    
    if ($request->has('niveau_id') && $request->niveau_id) {
        $query->where('niveau_id', $request->niveau_id);
    }
    
    return response()->json($query->orderBy('id')->get());
}

    public function matieres(Request $request): JsonResponse
    {
        return response()->json(
            Matiere::with('semestre.niveau')
                ->when($request->semestre_id, fn($q) =>
                    $q->where('semestre_id', $request->semestre_id)
                )
                ->get()
        );
    }

    public function storeMatiere(Request $request): JsonResponse
    {
        $request->validate([
            'nom'         => 'required|string|max:150',
            'semestre_id' => 'required|integer|exists:semestres,id',
            'coefficient' => 'required|numeric|min:0.5|max:10',
        ]);
        return response()->json(
            Matiere::create($request->only(['nom', 'semestre_id', 'coefficient']))->load('semestre'),
            201
        );
    }

    public function updateMatiere(Request $request, Matiere $matiere): JsonResponse
    {
        $request->validate([
            'nom'         => 'sometimes|string|max:150',
            'coefficient' => 'sometimes|numeric|min:0.5|max:10',
        ]);
        $matiere->update($request->only(['nom', 'coefficient']));
        return response()->json($matiere->fresh('semestre'));
    }

    public function destroyMatiere(Matiere $matiere): JsonResponse
    {
        if ($matiere->notes()->exists()) {
            return response()->json([
                'message' => 'Impossible — des notes existent pour cette matière.',
            ], 422);
        }
        $matiere->delete();
        return response()->json(['message' => 'Matière supprimée.']);
    }
}