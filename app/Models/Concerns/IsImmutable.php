<?php

namespace App\Models\Concerns;

use LogicException;

/**
 * Rend un modèle immuable une fois enregistré.
 *
 * Utilisé pour l'historique du stock : une opération ou un mouvement enregistré
 * ne doit plus jamais changer. Une erreur se corrige par une nouvelle opération,
 * ce qui garde l'historique exact.
 */
trait IsImmutable
{
    /**
     * Branche les gardes sur les événements Eloquent. Laravel appelle automatiquement
     * cette méthode pour tout modèle qui utilise le trait.
     */
    public static function bootIsImmutable(): void
    {
        static::updating(static function (): never {
            throw new LogicException(static::class.' est immuable : il ne peut pas être modifié.');
        });

        static::deleting(static function (): never {
            throw new LogicException(static::class.' est immuable : il ne peut pas être supprimé.');
        });
    }
}
