<?php

namespace App\Http\Requests\Store;

use App\Http\Requests\PaginatedRequest;

/**
 * Valide les filtres et la pagination de la liste des magasins.
 */
class ListStoresRequest extends PaginatedRequest
{
    protected function filterRules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:100'],
        ];
    }

    /**
     * Texte recherché dans le code et le nom du magasin.
     */
    public function search(): ?string
    {
        return $this->validated('search');
    }
}
