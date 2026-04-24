<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OtpVerification extends Model
{
    protected $table      = 'otp_verifications';
    public    $timestamps = false;

    protected $fillable = [
        'utilisateur_id',
        'code_otp',
        'expire_le',
        'est_utilise',
    ];

    protected $casts = [
        'expire_le'   => 'datetime',
        'est_utilise' => 'boolean',
    ];

    // ── Relations ─────────────────────────────────────────────────────────────

    public function utilisateur()
    {
        return $this->belongsTo(Utilisateur::class, 'utilisateur_id', 'id');
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    public function isExpire(): bool
    {
        return $this->expire_le->isPast();
    }

    public function isValide(): bool
    {
        return !$this->est_utilise && !$this->isExpire();
    }
}