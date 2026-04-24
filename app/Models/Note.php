<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Note extends Model
{
    use HasFactory;

    protected $table = 'notes';

    protected $fillable = [
        'etudiant_id',
        'matiere_id',
        'type_note',
        'note',
        'annee_academique',
    ];

    protected $casts = [
        'note' => 'float',
    ];

    public function etudiant()
    {
        return $this->belongsTo(Etudiant::class, 'etudiant_id', 'id');
    }

    public function matiere()
    {
        return $this->belongsTo(Matiere::class, 'matiere_id', 'id');
    }
}