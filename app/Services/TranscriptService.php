<?php

namespace App\Services;

use App\Models\Etudiant;
use App\Models\Note;

class TranscriptService
{
    public function generer(Etudiant $etudiant, string $anneeAcademique): array
    {
        $notes = Note::where('etudiant_id', $etudiant->id)
            ->where('annee_academique', $anneeAcademique)
            ->with(['matiere.semestre.niveau'])
            ->get();

        if ($notes->isEmpty()) {
            return [
                'etudiant'         => $etudiant->load(['filiere', 'niveau']),
                'annee_academique' => $anneeAcademique,
                'semestres'        => [],
                'moyenne_generale' => null,
            ];
        }

        $parSemestre  = $notes->groupBy(fn($n) => $n->matiere->semestre_id);
        $semestresData = [];
        $totalPondere  = 0;
        $totalCoeff    = 0;

        foreach ($parSemestre as $semId => $semNotes) {
            $semestre     = $semNotes->first()->matiere->semestre;
            $semPondere   = 0;
            $semCoeff     = 0;
            $matieresList = [];

            foreach ($semNotes as $n) {
                $coeff       = (float) $n->matiere->coefficient;
                $semPondere += $n->note * $coeff;
                $semCoeff   += $coeff;

                $matieresList[] = [
                    'matiere'     => $n->matiere->nom,
                    'coefficient' => $coeff,
                    'note'        => $n->note,
                    'mention'     => $this->mention($n->note),
                    'valide'      => $n->note >= 10,
                ];
            }

            $moyenne       = $semCoeff > 0 ? round($semPondere / $semCoeff, 2) : 0;
            $totalPondere += $semPondere;
            $totalCoeff   += $semCoeff;

            $semestresData[] = [
                'semestre' => $semestre->nom,
                'niveau'   => $semestre->niveau->nom,
                'moyenne'  => $moyenne,
                'mention'  => $this->mention($moyenne),
                'valide'   => $moyenne >= 10,
                'matieres' => $matieresList,
            ];
        }

        usort($semestresData, fn($a, $b) => strcmp($a['semestre'], $b['semestre']));

        $moyenneGenerale = $totalCoeff > 0
            ? round($totalPondere / $totalCoeff, 2)
            : null;

        return [
            'etudiant'         => $etudiant->load(['filiere.departement', 'niveau']),
            'annee_academique' => $anneeAcademique,
            'semestres'        => $semestresData,
            'moyenne_generale' => $moyenneGenerale,
            'mention_generale' => $moyenneGenerale ? $this->mention($moyenneGenerale) : null,
        ];
    }

    private function mention(float $note): string
    {
        return match(true) {
            $note >= 16 => 'Très Bien',
            $note >= 14 => 'Bien',
            $note >= 12 => 'Assez Bien',
            $note >= 10 => 'Passable',
            default     => 'Insuffisant',
        };
    }
}