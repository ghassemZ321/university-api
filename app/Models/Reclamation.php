<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Reclamation extends Model
{
    use HasFactory;

    protected $table = 'reclamations';

    protected $fillable = [
        'etudiant_id',
        'semestre_id',
        'message',
        'statut',
        'reponse',
        'repondu_par',
        'repondu_le',
    ];

    protected $casts = [
        'repondu_le' => 'datetime',
    ];

    // ── Relations ─────────────────────────────────────────────────────────────

    public function etudiant()
    {
        return $this->belongsTo(Etudiant::class, 'etudiant_id', 'id');
    }

    public function semestre()
    {
        return $this->belongsTo(Semestre::class, 'semestre_id', 'id');
    }

    public function repondant()
    {
        return $this->belongsTo(Utilisateur::class, 'repondu_par', 'id');
    }
}