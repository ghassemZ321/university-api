<?php

namespace App\Services;

use App\Models\OtpVerification;
use App\Models\Utilisateur;
use Carbon\Carbon;
use Illuminate\Support\Facades\Mail;

class OtpService
{
    public function generer(Utilisateur $utilisateur): OtpVerification
    {
        OtpVerification::where('utilisateur_id', $utilisateur->id)
            ->where('est_utilise', false)
            ->update(['est_utilise' => true]);

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        $otp = OtpVerification::create([
            'utilisateur_id' => $utilisateur->id,
            'code_otp'       => $code,
            'expire_le'      => Carbon::now()->addMinutes(10),
            'est_utilise'    => false,
        ]);

        $this->envoyerEmail($utilisateur, $code);

        return $otp;
    }

    public function verifier(Utilisateur $utilisateur, string $code): bool
    {
        $otp = OtpVerification::where('utilisateur_id', $utilisateur->id)
            ->where('code_otp', $code)
            ->where('est_utilise', false)
            ->latest('id')
            ->first();

        if (!$otp) {
            throw new \Exception('Code OTP invalide.', 422);
        }

        if ($otp->isExpire()) {
            throw new \Exception('Code OTP expiré. Veuillez en demander un nouveau.', 422);
        }

        $otp->update(['est_utilise' => true]);
        $utilisateur->update(['statut' => 'actif']);

        return true;
    }

    private function envoyerEmail(Utilisateur $utilisateur, string $code): void
    {
        Mail::send([], [], function ($message) use ($utilisateur, $code) {
            $message->to($utilisateur->email)
                ->subject('Votre code OTP — ISCAE')
                ->html("
                    <div style='font-family:Arial,sans-serif;max-width:480px;margin:auto'>
                        <h2 style='background:#1a3a6c;color:#fff;padding:20px;margin:0'>
                            ISCAE — Code de vérification
                        </h2>
                        <div style='padding:24px'>
                            <p>Votre code OTP est :</p>
                            <div style='font-size:36px;font-weight:bold;letter-spacing:10px;
                                        color:#1a3a6c;background:#f0f4ff;padding:20px;
                                        text-align:center;border-radius:8px'>
                                {$code}
                            </div>
                            <p style='color:#888;margin-top:16px'>
                                Expire dans <strong>10 minutes</strong>.
                                Ne le partagez jamais.
                            </p>
                        </div>
                    </div>
                ");
        });
    }
}