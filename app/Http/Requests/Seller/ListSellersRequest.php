<?php

namespace App\Http\Requests\Seller;

use App\Http\Requests\PaginatedRequest;

/**
 * Valide les filtres et la pagination de la liste des vendeurs.
 */
class ListSellersRequest extends PaginatedRequest
{
    protected function filterRules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:100'],
            'store_id' => ['nullable', 'integer', 'exists:stores,id'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    /**
     * Texte recherché dans le prénom, le nom et l'e-mail.
     */
    public function search(): ?string
    {
        return $this->validated('search');
    }

    public function storeId(): ?int
    {
        return $this->filled('store_id') ? $this->integer('store_id') : null;
    }

    /**
     * Filtre sur le statut ; null quand le paramètre est absent (tous les vendeurs).
     */
    public function isActive(): ?bool
    {
        return $this->filled('is_active') ? $this->boolean('is_active') : null;
    }
}
