<?php

namespace App\Http\Requests\Stock;

use App\Http\Requests\PaginatedRequest;

/**
 * Valide les filtres et la pagination de la liste des stocks sous leur seuil d'alerte.
 */
class ListLowStocksRequest extends PaginatedRequest
{
    protected function filterRules(): array
    {
        return [
            'store_id' => ['nullable', 'integer', 'exists:stores,id'],
            'article_id' => ['nullable', 'integer', 'exists:articles,id'],
        ];
    }

    public function storeId(): ?int
    {
        return $this->filled('store_id') ? $this->integer('store_id') : null;
    }

    public function articleId(): ?int
    {
        return $this->filled('article_id') ? $this->integer('article_id') : null;
    }
}
