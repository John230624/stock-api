<?php

namespace App\Models;

use Database\Factories\ArticleFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Article du catalogue, commun à tous les magasins.
 *
 * @property int $id
 * @property string $sku
 * @property string $name
 * @property string|null $description
 * @property int $price Prix en centimes de dollar US.
 */
class Article extends Model
{
    /** @use HasFactory<ArticleFactory> */
    use HasFactory;

    protected $fillable = [
        'sku',
        'name',
        'description',
        'price',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price' => 'integer',
        ];
    }

    /**
     * Filtre les articles dont le SKU ou le nom contient le texte donné.
     * Sans texte, la requête n'est pas modifiée.
     *
     * @param  Builder<Article>  $query
     */
    public function scopeSearch(Builder $query, ?string $term): void
    {
        if ($term === null || $term === '') {
            return;
        }

        $query->where(function (Builder $query) use ($term): void {
            $query->where('sku', 'like', "%{$term}%")
                ->orWhere('name', 'like', "%{$term}%");
        });
    }

    /**
     * Filtre sur une fourchette de prix en centimes, bornes incluses et facultatives.
     *
     * @param  Builder<Article>  $query
     */
    public function scopePriceBetween(Builder $query, ?int $min, ?int $max): void
    {
        $query
            ->when($min !== null, fn (Builder $query) => $query->where('price', '>=', $min))
            ->when($max !== null, fn (Builder $query) => $query->where('price', '<=', $max));
    }

    /**
     * Lignes de stock de cet article, une par magasin.
     *
     * @return HasMany<Stock, $this>
     */
    public function stocks(): HasMany
    {
        return $this->hasMany(Stock::class);
    }
}
