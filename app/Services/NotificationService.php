<?php

namespace App\Services;

use App\Models\Notification;
use App\Models\Utilisateur;

class NotificationService
{
    public function envoyer(
        Utilisateur $utilisateur,
        string $message,
        string $titre = 'Notification',
        string $type  = 'general'
    ): Notification {
        return Notification::create([
            'utilisateur_id' => $utilisateur->id,
            'titre'          => $titre,
            'message'        => $message,
            'type'           => $type,
            'lu'             => false,
        ]);
    }

    public function marquerLu(int $id, int $utilisateurId): bool
    {
        return (bool) Notification::where('id', $id)
            ->where('utilisateur_id', $utilisateurId)
            ->update(['lu' => true]);
    }

    public function marquerTousLus(int $utilisateurId): int
    {
        return Notification::where('utilisateur_id', $utilisateurId)
            ->where('lu', false)
            ->update(['lu' => true]);
    }
}