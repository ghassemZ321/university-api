<?php

namespace App\Http\Controllers;

use App\Models\Note;
use App\Models\Reclamation;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReclamationController extends Controller
{
    public function __construct(private readonly NotificationService $notifications) {}

    public function index(Request $request): JsonResponse
    {
        $utilisateur = $request->user();

        $query = Reclamation::with([
            'etudiant.utilisateur',
            'etudiant.filiere',
            'etudiant.niveau',
            'semestre',
            'repondant',
        ])->when($request->statut, fn($q) => $q->where('statut', $request->statut));

        if ($utilisateur->isEtudiant()) {
            $query->where('etudiant_id', $utilisateur->etudiant->id);
        }

        return response()->json($query->orderBy('created_at', 'desc')->paginate(20));
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'semestre_id' => 'required|integer|exists:semestres,id',
            'message'     => 'required|string|min:10|max:2000',
        ]);

        // Vérifier si le semestre est ouvert
        $semestre_id = $request->semestre_id;
        $ouvert = \App\Models\Parametre::get("reclamation_semestre_{$semestre_id}", 'false') === 'true';
        if (!$ouvert) {
            return response()->json([
                'message' => "Les réclamations sont fermées pour ce semestre.",
            ], 403);
        }

        $etudiant = $request->user()->etudiant;

        $ouvertes = Reclamation::where('etudiant_id', $etudiant->id)
            ->where('semestre_id', $request->semestre_id)
            ->whereIn('statut', ['en_attente', 'en_cours'])
            ->count();

        if ($ouvertes >= 3) {
            return response()->json([
                'message' => 'Vous avez déjà 3 réclamations ouvertes pour ce semestre.',
            ], 422);
        }

        $reclamation = Reclamation::create([
            'etudiant_id' => $etudiant->id,
            'semestre_id' => $request->semestre_id,
            'message'     => $request->message,
            'statut'      => 'en_attente',
        ]);

        return response()->json($reclamation->load('semestre'), 201);
    }

    public function update(Request $request, Reclamation $reclamation): JsonResponse
    {
        $request->validate([
            'statut'        => 'required|in:en_cours,resolu,rejete',
            'reponse'       => 'nullable|string|max:2000',
            'note_corrigee' => 'nullable|numeric|min:0|max:20',
        ]);

        // Réponse obligatoire pour résolu/rejeté
        if (in_array($request->statut, ['resolu', 'rejete']) && empty($request->reponse)) {
            return response()->json([
                'message' => 'Données invalides.',
                'erreurs' => ['reponse' => ['Une réponse est obligatoire pour résoudre ou rejeter.']],
            ], 422);
        }

        $reclamation->update([
            'statut'      => $request->statut,
            'reponse'     => $request->reponse ?? null,
            'repondu_par' => $request->user()->id,
            'repondu_le'  => now(),
        ]);

        // Si résolu → corriger la note automatiquement
        if ($request->statut === 'resolu') {
            $this->corrigerNote($reclamation, $request->note_corrigee);
        }

        // Notifier l'étudiant
        if ($reclamation->etudiant?->utilisateur) {
            $statutLabel = match($request->statut) {
                'resolu'   => 'résolue ✅',
                'rejete'   => 'rejetée ❌',
                'en_cours' => 'en cours de traitement 🔄',
                default    => $request->statut,
            };
            $this->notifications->envoyer(
                $reclamation->etudiant->utilisateur,
                "Votre réclamation REC-" . str_pad($reclamation->id, 4, '0', STR_PAD_LEFT) . " est {$statutLabel}.",
                'Mise à jour réclamation',
                'reclamation'
            );
        }

        return response()->json(
            $reclamation->fresh(['etudiant.utilisateur', 'semestre', 'repondant'])
        );
    }

    private function corrigerNote(Reclamation $reclamation, ?float $noteCorrigee): void
    {
        try {
            // Si admin a fourni une note corrigée directement — l'utiliser
            if ($noteCorrigee !== null) {
                $message  = $reclamation->message ?? '';
                $typeNote = 'examen'; // défaut

                // Parser le type depuis le message [EXAMEN], [DEVOIR], [RATTRAPAGE]
                if (preg_match('/\[([A-Z]+)\]/i', $message, $m)) {
                    $typeNote = strtolower($m[1]);
                }

                $etudiant = $reclamation->etudiant;
                if (!$etudiant) return;

                $updated = Note::where('etudiant_id', $etudiant->id)
                    ->where('type_note', $typeNote)
                    ->whereHas('matiere', function ($q) use ($reclamation) {
                        $q->where('semestre_id', $reclamation->semestre_id);
                    })
                    ->update(['note' => $noteCorrigee]);

                \Illuminate\Support\Facades\Log::info("Note corrigée: etudiant={$etudiant->id}, semestre={$reclamation->semestre_id}, type={$typeNote}, note={$noteCorrigee}, rows={$updated}");
                return;
            }

            // Sinon parser la note réclamée depuis le message
            $message = $reclamation->message ?? '';

            preg_match('/\[([A-Z]+)\]/i', $message, $typeMatch);
            $typeNote = isset($typeMatch[1]) ? strtolower($typeMatch[1]) : 'examen';

            // Parser "→ 15/20"
            preg_match('/→\s*([\d.]+)\s*\/20/i', $message, $noteMatch);
            if (empty($noteMatch)) {
                preg_match('/r[eé]clam[eé]e?\s*:\s*([\d.]+)/i', $message, $noteMatch);
            }
            $note = isset($noteMatch[1]) ? floatval($noteMatch[1]) : null;

            if (!$note || $note < 0 || $note > 20) return;

            $etudiant = $reclamation->etudiant;
            if (!$etudiant) return;

            Note::where('etudiant_id', $etudiant->id)
                ->where('type_note', $typeNote)
                ->whereHas('matiere', function ($q) use ($reclamation) {
                    $q->where('semestre_id', $reclamation->semestre_id);
                })
                ->update(['note' => $note]);

        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Correction note échouée', [
                'reclamation_id' => $reclamation->id,
                'erreur'         => $e->getMessage(),
            ]);
        }
    }
}