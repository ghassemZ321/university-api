<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Matiere extends Model
{
    use HasFactory;

    protected $table      = 'matieres';
    public    $timestamps = false;

    protected $fillable = [
        'nom',
        'semestre_id',
        'coefficient',
    ];

    protected $casts = [
        'coefficient' => 'float',
    ];

    // ── Relations ─────────────────────────────────────────────────────────────

    public function semestre()
    {
        return $this->belongsTo(Semestre::class, 'semestre_id', 'id');
    }

    public function notes()
    {
        return $this->hasMany(Note::class, 'matiere_id', 'id');
    }
}