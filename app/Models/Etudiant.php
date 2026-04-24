<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Etudiant extends Model
{
    use HasFactory;

    protected $table      = 'etudiants';
    public    $timestamps = false;

    protected $fillable = [
        'utilisateur_id',
        'nni',
        'matricule',
        'prenom',
        'nom',
        'filiere_id',
        'niveau_id',
    ];

    // ── Relations ─────────────────────────────────────────────────────────────

    public function utilisateur()
    {
        return $this->belongsTo(Utilisateur::class, 'utilisateur_id', 'id');
    }

    public function filiere()
    {
        return $this->belongsTo(Filiere::class, 'filiere_id', 'id');
    }

    public function niveau()
    {
        return $this->belongsTo(Niveau::class, 'niveau_id', 'id');
    }

    public function notes()
    {
        return $this->hasMany(Note::class, 'etudiant_id', 'id');
    }

    public function reclamations()
    {
        return $this->hasMany(Reclamation::class, 'etudiant_id', 'id');
    }

    public function documents()
    {
        return $this->hasMany(Document::class, 'etudiant_id', 'id');
    }

    // ── Accessors ─────────────────────────────────────────────────────────────

    public function getNomCompletAttribute(): string
    {
        return "{$this->prenom} {$this->nom}";
    }
}