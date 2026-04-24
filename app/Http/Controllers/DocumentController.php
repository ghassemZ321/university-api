<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\Etudiant;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class DocumentController extends Controller
{
    public function __construct(private readonly NotificationService $notifications) {}

    public function index(Request $request): JsonResponse
    {
        $utilisateur = $request->user();

        $query = Document::with(['etudiant.utilisateur', 'uploadeur'])
            ->when($request->type, fn($q) => $q->where('type', $request->type));

        if ($utilisateur->isEtudiant()) {
            $query->where('etudiant_id', $utilisateur->etudiant->id);
        } elseif ($request->etudiant_id) {
            $query->where('etudiant_id', $request->etudiant_id);
        }

        return response()->json($query->orderBy('created_at', 'desc')->get());
    }

public function upload(Request $request): JsonResponse
{
    $request->validate([
        'etudiant_id' => 'required|integer|exists:etudiants,id',
        'type'        => 'required|string|max:50',
        'titre'       => 'required|string|max:255',
        'fichier'     => 'required|file|max:10240',
    ]);

    $etudiant   = Etudiant::findOrFail($request->etudiant_id);
    $fichier    = $request->file('fichier');
    $nomFichier = uniqid('doc_') . '.pdf';
    $chemin     = $fichier->storeAs(
        "documents/{$etudiant->matricule}",
        $nomFichier,
        'private'
    );

    $document = Document::create([
        'etudiant_id'    => $etudiant->id,
        'televerse_par'  => $request->user()->id,
        'type'           => $request->type,
        'titre'          => $request->titre,
        'chemin_fichier' => $chemin,
        'nom_original'   => $fichier->getClientOriginalName(),
        'taille_fichier' => $fichier->getSize(),
    ]);

    if ($etudiant->utilisateur) {
        $this->notifications->envoyer(
            $etudiant->utilisateur,
            "Un nouveau document ({$request->titre}) a été ajouté.",
            'Nouveau document',
            'document'
        );
    }

    return response()->json($document->load(['etudiant', 'uploadeur']), 201);
}

   public function telecharger(Request $request, Document $document)
{
    $utilisateur = $request->user();

    if ($utilisateur->isEtudiant() &&
        $document->etudiant_id !== $utilisateur->etudiant->id) {
        return response()->json(['message' => 'Accès refusé.'], 403);
    }

    $chemin = storage_path('app/private/' . $document->chemin_fichier);

    if (!file_exists($chemin)) {
        return response()->json(['message' => 'Fichier introuvable.'], 404);
    }

    return response()->download(
        $chemin,
        $document->nom_original ?? 'document.pdf',
        ['Content-Type' => 'application/pdf']
    );
}
}