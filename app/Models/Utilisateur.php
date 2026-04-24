<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class Utilisateur extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $table      = 'utilisateurs';
    public    $timestamps = true;

    protected $fillable = [
        'email',
        'mot_de_passe',
        'role',
        'matricule',
        'statut',
    ];

    protected $hidden = [
        'mot_de_passe',
    ];

    // Pas de cast hashed — on utilise Hash::make() manuellement
    protected $casts = [];

    // Sanctum utilise cette méthode pour vérifier le mot de passe
    public function getAuthPassword(): string
    {
        return $this->mot_de_passe;
    }

    // ── Relations ─────────────────────────────────────────────────────────────

    public function etudiant()
    {
        return $this->hasOne(Etudiant::class, 'utilisateur_id', 'id');
    }

    public function notifications()
    {
        return $this->hasMany(Notification::class, 'utilisateur_id', 'id');
    }

    public function otpVerifications()
    {
        return $this->hasMany(OtpVerification::class, 'utilisateur_id', 'id');
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    public function isAdmin(): bool    { return $this->role === 'admin'; }
    public function isEtudiant(): bool { return $this->role === 'etudiant'; }
    public function isActif(): bool    { return $this->statut === 'actif'; }
}