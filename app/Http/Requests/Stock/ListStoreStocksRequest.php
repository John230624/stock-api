<?php

namespace App\Http\Requests\Stock;

use App\Http\Requests\PaginatedRequest;

/**
 * Valide les filtres et la pagination du stock d'un magasin.
 */
class ListStoreStocksRequest extends PaginatedRequest
{
    protected function filterRules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:100'],
            'low_stock' => ['nullable', 'boolean'],
        ];
    }

    /**
     * Texte recherché dans le SKU et le nom de l'article.
     */
    public function search(): ?string
    {
        return $this->validated('search');
    }

    /**
     * Ne garder que les articles sous leur seuil d'alerte.
     */
    public function onlyLowStock(): bool
    {
        return $this->boolean('low_stock');
    }
}
