<?php

namespace App\Exceptions\Domain;

use RuntimeException;

/**
 * Violation d'une règle métier : la requête est valide sur la forme,
 * mais l'état du système ne permet pas de l'exécuter.
 *
 * Chaque sous-classe fournit un code d'erreur stable, que les clients de l'API
 * peuvent tester sans dépendre du libellé, et un statut HTTP.
 * La mise en forme JSON est faite par App\Exceptions\ApiExceptionRenderer.
 */
abstract class BusinessRuleException extends RuntimeException
{
    /**
     * Code d'erreur stable, en MAJUSCULES_SNAKE_CASE (ex. INSUFFICIENT_STOCK).
     */
    abstract public function errorCode(): string;

    /**
     * Statut HTTP de la réponse. 422 par défaut : la requête ne peut pas être traitée.
     */
    public function httpStatus(): int
    {
        return 422;
    }

    /**
     * Informations complémentaires exposées au client pour comprendre le refus.
     *
     * @return array<string, mixed>
     */
    public function details(): array
    {
        return [];
    }
}
