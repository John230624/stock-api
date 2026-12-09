<?php

namespace App\Http\Requests\Article;

use App\Http\Requests\PaginatedRequest;

/**
 * Valide les filtres et la pagination de la liste des articles.
 * Les bornes de prix sont exprimées en centimes, comme le champ price.
 */
class ListArticlesRequest extends PaginatedRequest
{
    protected function filterRules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:100'],
            'min_price' => ['nullable', 'integer', 'min:0'],
            'max_price' => ['nullable', 'integer', 'min:0', 'gte:min_price'],
        ];
    }

    /**
     * Texte recherché dans le SKU et le nom.
     */
    public function search(): ?string
    {
        return $this->validated('search');
    }

    public function minPrice(): ?int
    {
        return $this->filled('min_price') ? $this->integer('min_price') : null;
    }

    public function maxPrice(): ?int
    {
        return $this->filled('max_price') ? $this->integer('max_price') : null;
    }
}
