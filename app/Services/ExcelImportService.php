<?php

namespace App\Services;

use App\Models\Etudiant;
use App\Models\Note;
use App\Models\Filiere;
use App\Models\Niveau;
use App\Models\Utilisateur;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

class ExcelImportService
{
    private array $erreurs = [];
    private int   $crees   = 0;
    private int   $ignores = 0;

    public function importerEtudiants(\Illuminate\Http\UploadedFile $fichier): array
    {
        $this->erreurs = [];
        $this->crees   = 0;
        $this->ignores = 0;

        $lignes = $this->lireCSV($fichier->getPathname());
        if (empty($lignes)) return $this->resultat('Fichier vide.');

        $entetes = array_map('strtolower', array_map('trim', array_shift($lignes)));

        foreach ($lignes as $index => $ligne) {
            $num = $index + 2;
            if (count($entetes) !== count($ligne)) continue;
            $data = array_combine($entetes, $ligne);
            if (empty(array_filter($data))) continue;

            DB::beginTransaction();
            try {
                $this->traiterLigneEtudiant($data, $num);
                DB::commit();
            } catch (\Throwable $e) {
                DB::rollBack();
                $this->erreurs[] = "Ligne {$num} : {$e->getMessage()}";
                $this->ignores++;
                Log::warning('Import CSV étudiants', ['ligne' => $num, 'erreur' => $e->getMessage()]);
            }
        }

        return $this->resultat();
    }

    public function importerNotes(\Illuminate\Http\UploadedFile $fichier): array
    {
        $this->erreurs = [];
        $this->crees   = 0;
        $this->ignores = 0;

        $lignes = $this->lireCSV($fichier->getPathname());
        if (empty($lignes)) return $this->resultat('Fichier vide.');

        $entetes = array_map('strtolower', array_map('trim', array_shift($lignes)));

        foreach ($lignes as $index => $ligne) {
            $num = $index + 2;
            if (count($entetes) !== count($ligne)) continue;
            $data = array_combine($entetes, $ligne);
            if (empty(array_filter($data))) continue;

            DB::beginTransaction();
            try {
                $requis = ['etudiant_id', 'matiere_id', 'type_note', 'note', 'annee_academique'];
                foreach ($requis as $champ) {
                    if (!isset($data[$champ]) || trim($data[$champ]) === '') {
                        throw new \InvalidArgumentException("Champ manquant : {$champ}");
                    }
                }

                $typeNote = strtolower(trim($data['type_note']));
                if (!in_array($typeNote, ['devoir', 'examen', 'rattrapage'])) {
                    throw new \InvalidArgumentException("type_note invalide : {$typeNote}");
                }

                $note = floatval($data['note']);
                if ($note < 0 || $note > 20) {
                    throw new \InvalidArgumentException("Note invalide : {$data['note']}");
                }

                Note::updateOrCreate(
                    [
                        'etudiant_id'      => intval($data['etudiant_id']),
                        'matiere_id'       => intval($data['matiere_id']),
                        'type_note'        => $typeNote,
                        'annee_academique' => trim($data['annee_academique']),
                    ],
                    ['note' => $note]
                );

                $this->crees++;
                DB::commit();
            } catch (\Throwable $e) {
                DB::rollBack();
                $this->erreurs[] = "Ligne {$num} : {$e->getMessage()}";
                $this->ignores++;
                Log::warning('Import CSV notes', ['ligne' => $num, 'erreur' => $e->getMessage()]);
            }
        }

        return $this->resultat();
    }

    private function lireCSV(string $chemin): array
    {
        $lignes = [];
        $handle = fopen($chemin, 'r');
        if ($handle === false) throw new \Exception('Impossible de lire le fichier CSV.');

        $bom = fread($handle, 3);
        if ($bom !== "\xEF\xBB\xBF") rewind($handle);

        $premiereLigne = fgets($handle);
        rewind($handle);
        $bom2 = fread($handle, 3);
        if ($bom2 !== "\xEF\xBB\xBF") rewind($handle);
        $sep = str_contains($premiereLigne, ';') ? ';' : ',';

        while (($ligne = fgetcsv($handle, 1000, $sep)) !== false) {
            $lignes[] = $ligne;
        }

        fclose($handle);
        return $lignes;
    }

    private function traiterLigneEtudiant(array $data, int $num): void
    {
        $requis = ['nni', 'matricule', 'prenom', 'nom', 'filiere_id', 'niveau_id'];
        foreach ($requis as $champ) {
            if (empty($data[$champ])) throw new \InvalidArgumentException("Champ manquant : {$champ}");
        }

        if (!Filiere::find($data['filiere_id'])) throw new \InvalidArgumentException("filiere_id {$data['filiere_id']} introuvable.");
        if (!Niveau::find($data['niveau_id']))   throw new \InvalidArgumentException("niveau_id {$data['niveau_id']} introuvable.");

        if (Etudiant::where('nni', $data['nni'])->orWhere('matricule', $data['matricule'])->exists()) {
            throw new \InvalidArgumentException("NNI ou matricule déjà existant.");
        }

        // Créer seulement l'étudiant — il créera son compte lui-même
        Etudiant::create([
            'utilisateur_id' => null,
            'nni'            => $data['nni'],
            'matricule'      => strtoupper(trim($data['matricule'])),
            'prenom'         => $data['prenom'],
            'nom'            => $data['nom'],
            'filiere_id'     => intval($data['filiere_id']),
            'niveau_id'      => intval($data['niveau_id']),
        ]);

        $this->crees++;
    }

    private function resultat(string $message = null): array
    {
        return [
            'crees'   => $this->crees,
            'ignores' => $this->ignores,
            'erreurs' => $this->erreurs,
            'message' => $message ?? "{$this->crees} ligne(s) importée(s), {$this->ignores} ignorée(s).",
        ];
    }
}