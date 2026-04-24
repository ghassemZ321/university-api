<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Niveau extends Model
{
    use HasFactory;

    protected $table      = 'niveaux';
    public    $timestamps = false;

    protected $fillable = ['nom'];

    // ── Relations ─────────────────────────────────────────────────────────────

    public function semestres()
    {
        return $this->hasMany(Semestre::class, 'niveau_id', 'id');
    }

    public function etudiants()
    {
        return $this->hasMany(Etudiant::class, 'niveau_id', 'id');
    }
}