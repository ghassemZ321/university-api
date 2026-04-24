<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Filiere extends Model
{
    use HasFactory;

    protected $table      = 'filieres';
    public    $timestamps = false;

    protected $fillable = [
        'nom',
        'departement_id',
    ];

    // ── Relations ─────────────────────────────────────────────────────────────

    public function departement()
    {
        return $this->belongsTo(Departement::class, 'departement_id', 'id');
    }

    public function etudiants()
    {
        return $this->hasMany(Etudiant::class, 'filiere_id', 'id');
    }
}