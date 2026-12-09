<?php

namespace App\Exceptions\Domain;

/**
 * Levée quand un transfert a le même magasin comme source et comme destination.
 *
 * La validation HTTP refuse déjà ce cas ; le service le revérifie pour rester
 * correct s'il est appelé depuis un autre point d'entrée (commande, job, test).
 */
final class SameStoreTransferException extends BusinessRuleException
{
    public function __construct(public readonly int $storeId)
    {
        parent::__construct('Le magasin source et le magasin destination doivent être différents.');
    }

    public function errorCode(): string
    {
        return 'SAME_STORE_TRANSFER';
    }

    public function details(): array
    {
        return ['store_id' => $this->storeId];
    }
}
