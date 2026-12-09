<?php

namespace App\Exceptions\Domain;

use App\Models\Seller;

/**
 * Levée quand un vendeur tente d'agir sur le stock d'un magasin
 * auquel il n'est pas affecté, ou alors qu'il est désactivé.
 */
final class SellerNotAllowedException extends BusinessRuleException
{
    private function __construct(
        string $message,
        public readonly int $sellerId,
        public readonly int $storeId,
        private readonly string $reason,
    ) {
        parent::__construct($message);
    }

    /**
     * Le vendeur appartient à un autre magasin.
     */
    public static function notAssignedTo(Seller $seller, int $storeId): self
    {
        return new self(
            "Le vendeur n'est pas affecté à ce magasin.",
            $seller->id,
            $storeId,
            'not_assigned_to_store',
        );
    }

    /**
     * Le vendeur est désactivé.
     */
    public static function inactive(Seller $seller, int $storeId): self
    {
        return new self(
            'Le vendeur est désactivé.',
            $seller->id,
            $storeId,
            'inactive',
        );
    }

    /**
     * Crée l'exception adaptée au cas du vendeur.
     */
    public static function for(Seller $seller, int $storeId): self
    {
        return $seller->is_active
            ? self::notAssignedTo($seller, $storeId)
            : self::inactive($seller, $storeId);
    }

    public function errorCode(): string
    {
        return 'SELLER_NOT_ALLOWED';
    }

    public function details(): array
    {
        return [
            'seller_id' => $this->sellerId,
            'store_id' => $this->storeId,
            'reason' => $this->reason,
        ];
    }
}
