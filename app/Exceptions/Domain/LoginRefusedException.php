<?php

namespace App\Exceptions\Domain;

/**
 * Levée quand une connexion est refusée.
 *
 * Deux cas, volontairement distincts :
 * - identifiants invalides (401) : le message ne dit pas si c'est l'e-mail ou le
 *   mot de passe qui est faux, pour ne pas révéler quels comptes existent ;
 * - compte désactivé (403) : les identifiants sont corrects, l'information
 *   peut donc être donnée sans risque.
 */
final class LoginRefusedException extends BusinessRuleException
{
    private function __construct(
        string $message,
        private readonly string $errorCode,
        private readonly int $status,
    ) {
        parent::__construct($message);
    }

    public static function invalidCredentials(): self
    {
        return new self('Identifiants invalides.', 'INVALID_CREDENTIALS', 401);
    }

    public static function inactiveSeller(): self
    {
        return new self('Ce compte vendeur est désactivé.', 'SELLER_INACTIVE', 403);
    }

    public function errorCode(): string
    {
        return $this->errorCode;
    }

    public function httpStatus(): int
    {
        return $this->status;
    }
}
