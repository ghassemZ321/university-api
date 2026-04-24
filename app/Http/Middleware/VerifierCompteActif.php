<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifierCompteActif
{
    public function handle(Request $request, Closure $next): Response
    {
        $utilisateur = $request->user();

        if ($utilisateur && !$utilisateur->isActif()) {
            $utilisateur->currentAccessToken()->delete();
            return response()->json([
                'message' => 'Compte inactif. Veuillez vérifier votre OTP.',
            ], 403);
        }

        return $next($request);
    }
}