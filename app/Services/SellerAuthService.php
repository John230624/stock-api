<?php

namespace App\Services;

use App\Exceptions\Domain\LoginRefusedException;
use App\Models\Seller;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\NewAccessToken;

/**
 * Connexion et déconnexion des vendeurs par jeton d'API (Laravel Sanctum).
 */
final class SellerAuthService
{
    /**
     * Vérifie les identifiants et délivre un nouveau jeton.
     *
     * Le jeton en clair n'est disponible qu'ici, une seule fois : la base n'en
     * conserve qu'une empreinte.
     *
     * @param  string  $deviceName  Libellé du jeton (poste de caisse, application…), pour le retrouver ensuite.
     *
     * @throws LoginRefusedException
     */
    public function login(string $email, string $password, string $deviceName): NewAccessToken
    {
        $seller = Seller::query()->where('email', $email)->first();

        if ($seller === null || $seller->password === null || ! Hash::check($password, $seller->password)) {
            throw LoginRefusedException::invalidCredentials();
        }

        if (! $seller->is_active) {
            throw LoginRefusedException::inactiveSeller();
        }

        return $seller->createToken($deviceName);
    }

    /**
     * Révoque le jeton utilisé pour la requête en cours. Les autres jetons du vendeur
     * (autres postes) restent valides.
     */
    public function logout(Seller $seller): void
    {
        $seller->currentAccessToken()->delete();
    }

    /**
     * Révoque tous les jetons d'un vendeur, par exemple lors de sa désactivation.
     */
    public function revokeAllTokens(Seller $seller): void
    {
        $seller->tokens()->delete();
    }
}
