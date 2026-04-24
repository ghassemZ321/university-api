<?php

namespace App\Http\Controllers;

use App\Services\ExcelImportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ExcelImportController extends Controller
{
    public function __construct(private readonly ExcelImportService $importer) {}

    public function etudiants(Request $request): JsonResponse
    {
        $request->validate([
            'fichier' => 'required|file|mimes:xlsx,xls,csv|max:5120',
        ]);

        $resultat = $this->importer->importerEtudiants($request->file('fichier'));

        return response()->json($resultat, $resultat['crees'] > 0 ? 200 : 422);
    }

    public function importerNotes(Request $request): JsonResponse
    {
        $request->validate([
            'fichier' => 'required|file|mimes:csv,txt|max:5120',
        ]);

        $resultat = $this->importer->importerNotes($request->file('fichier'));

        return response()->json($resultat);
    }
}