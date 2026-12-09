<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Quantité courante d'un article dans un magasin.
 *
 * La colonne quantity n'est volontairement pas « fillable » : elle ne doit évoluer
 * qu'à travers App\Services\StockService, qui enregistre le mouvement correspondant.
 *
 * @property int $id
 * @property int $store_id
 * @property int $article_id
 * @property int $quantity
 * @property int $low_stock_threshold
 */
class Stock extends Model
{
    protected $fillable = [
        'store_id',
        'article_id',
        'low_stock_threshold',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'low_stock_threshold' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Store, $this>
     */
    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    /**
     * @return BelongsTo<Article, $this>
     */
    public function article(): BelongsTo
    {
        return $this->belongsTo(Article::class);
    }

    /**
     * Restreint la requête à la ligne de stock d'un article dans un magasin.
     *
     * @param  Builder<Stock>  $query
     */
    public function scopeForStoreArticle(Builder $query, int $storeId, int $articleId): void
    {
        $query->where('store_id', $storeId)->where('article_id', $articleId);
    }

    /**
     * Restreint la requête aux stocks strictement sous leur seuil d'alerte.
     *
     * @param  Builder<Stock>  $query
     */
    public function scopeBelowThreshold(Builder $query): void
    {
        $query->whereColumn('quantity', '<', 'low_stock_threshold');
    }

    /**
     * Filtre les stocks dont l'article a un SKU ou un nom contenant le texte donné.
     * Sans texte, la requête n'est pas modifiée.
     *
     * @param  Builder<Stock>  $query
     */
    public function scopeWhereArticleMatches(Builder $query, ?string $term): void
    {
        if ($term === null || $term === '') {
            return;
        }

        $query->whereHas('article', function (Builder $query) use ($term): void {
            $query->where('sku', 'like', "%{$term}%")
                ->orWhere('name', 'like', "%{$term}%");
        });
    }

    /**
     * Trie du manque le plus important au plus faible (seuil - quantité),
     * pour traiter en premier les réapprovisionnements les plus urgents.
     *
     * @param  Builder<Stock>  $query
     */
    public function scopeOrderByShortage(Builder $query): void
    {
        $query->orderByRaw('(low_stock_threshold - quantity) DESC')->orderBy('id');
    }

    /**
     * Indique si la quantité est strictement sous le seuil d'alerte.
     * Un seuil à 0 ne déclenche jamais d'alerte, la quantité ne pouvant pas être négative.
     */
    public function isBelowThreshold(): bool
    {
        return $this->quantity < $this->low_stock_threshold;
    }
}
