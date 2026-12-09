<?php

namespace App\Models;

use App\Enums\StockMovementType;
use App\Enums\StockOperationType;
use App\Models\Concerns\IsImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Mouvement unitaire de stock d'un article dans un magasin.
 *
 * @property int $id
 * @property string $operation_id
 * @property int $store_id
 * @property int $article_id
 * @property StockMovementType $type
 * @property int $quantity Toujours strictement positive.
 * @property int $stock_after Quantité en stock juste après le mouvement.
 * @property Carbon $created_at
 */
class StockMovement extends Model
{
    use IsImmutable;

    protected $fillable = [
        'operation_id',
        'store_id',
        'article_id',
        'type',
        'quantity',
        'stock_after',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => StockMovementType::class,
            'quantity' => 'integer',
            'stock_after' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<StockOperation, $this>
     */
    public function operation(): BelongsTo
    {
        return $this->belongsTo(StockOperation::class, 'operation_id');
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
     * Restreint la requête aux mouvements d'un article dans un magasin.
     *
     * @param  Builder<StockMovement>  $query
     */
    public function scopeForStoreArticle(Builder $query, int $storeId, int $articleId): void
    {
        $query->where('store_id', $storeId)->where('article_id', $articleId);
    }

    /**
     * Filtre sur le sens du mouvement (entrée ou sortie). Sans valeur, aucun filtre.
     *
     * @param  Builder<StockMovement>  $query
     */
    public function scopeOfType(Builder $query, ?StockMovementType $type): void
    {
        if ($type !== null) {
            $query->where('type', $type);
        }
    }

    /**
     * Filtre sur la nature de l'opération parente (vente, transfert…). Sans valeur, aucun filtre.
     *
     * @param  Builder<StockMovement>  $query
     */
    public function scopeFromOperationType(Builder $query, ?StockOperationType $type): void
    {
        if ($type !== null) {
            $query->whereHas('operation', fn (Builder $query) => $query->where('type', $type));
        }
    }

    /**
     * Filtre sur une période de création, bornes incluses. Chaque borne est facultative.
     *
     * @param  Builder<StockMovement>  $query
     */
    public function scopeCreatedBetween(Builder $query, ?Carbon $from, ?Carbon $to): void
    {
        $query
            ->when($from, fn (Builder $query) => $query->where('created_at', '>=', $from))
            ->when($to, fn (Builder $query) => $query->where('created_at', '<=', $to));
    }
}
