<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Semestre extends Model
{
    use HasFactory;

    protected $table      = 'semestres';
    public    $timestamps = false;

    protected $fillable = [
        'nom',
        'niveau_id',
    ];

    // ── Relations ─────────────────────────────────────────────────────────────

    public function niveau()
    {
        return $this->belongsTo(Niveau::class, 'niveau_id', 'id');
    }

    public function matieres()
    {
        return $this->hasMany(Matiere::class, 'semestre_id', 'id');
    }

    public function reclamations()
    {
        return $this->hasMany(Reclamation::class, 'semestre_id', 'id');
    }
}