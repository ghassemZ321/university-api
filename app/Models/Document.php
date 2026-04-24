<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Document extends Model
{
    use HasFactory;

    protected $table      = 'documents';
    public    $timestamps = false;
    const     CREATED_AT  = 'created_at';

    protected $fillable = [
        'etudiant_id',
        'televerse_par',
        'type',
        'titre',
        'chemin_fichier',
        'nom_original',
        'taille_fichier',
    ];

    protected $casts = [
        'created_at' => 'datetime',
    ];

    // ── Relations ─────────────────────────────────────────────────────────────

    public function etudiant()
    {
        return $this->belongsTo(Etudiant::class, 'etudiant_id', 'id');
    }

    public function uploadeur()
    {
        return $this->belongsTo(Utilisateur::class, 'televerse_par', 'id');
    }
}