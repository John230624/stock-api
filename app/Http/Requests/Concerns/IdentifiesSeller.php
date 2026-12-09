<?php

namespace App\Http\Requests\Concerns;

use App\Models\Seller;
use LogicException;

/**
 * Donne accès au vendeur authentifié par le jeton de la requête.
 *
 * L'auteur d'une opération vient toujours de l'authentification, jamais d'un champ
 * du corps : un client ne peut pas agir au nom d'un autre vendeur.
 */
trait IdentifiesSeller
{
    protected function authenticatedSellerId(): int
    {
        $seller = $this->user();

        // Ne peut arriver que si la route n'est pas protégée par auth:sanctum.
        if (! $seller instanceof Seller) {
            throw new LogicException('Cette requête doit être authentifiée par un vendeur.');
        }

        return $seller->id;
    }
}
