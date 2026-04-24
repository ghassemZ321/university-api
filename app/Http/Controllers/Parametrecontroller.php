<?php

namespace App\Http\Controllers;

use App\Models\Parametre;
use App\Models\Semestre;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ParametreController extends Controller
{
    // Vérifier si les réclamations sont ouvertes (public)
    // Récupérer statut de tous les semestres
public function statutSemestres(): JsonResponse
{
    $semestres = Semestre::orderBy('id')->get();
    $result = [];
    foreach ($semestres as $s) {
        $ouvert = Parametre::get("reclamation_semestre_{$s->id}", 'false') === 'true';
        $result[] = [
            'semestre_id' => $s->id,
            'nom'         => $s->nom,
            'ouvert'      => $ouvert,
        ];
    }
    return response()->json($result);
}

// Admin toggle un semestre spécifique
public function toggleSemestre(Request $request, int $semestre_id): JsonResponse
{
    $request->validate(['ouvert' => 'required|boolean']);
    
    $semestre = \App\Models\Semestre::findOrFail($semestre_id);
    Parametre::set("reclamation_semestre_{$semestre_id}", $request->ouvert ? 'true' : 'false');
    
    return response()->json([
        'message'     => "Réclamations S{$semestre->nom} " . ($request->ouvert ? 'ouvertes' : 'fermées'),
        'semestre_id' => $semestre_id,
        'ouvert'      => $request->ouvert,
    ]);
}
}