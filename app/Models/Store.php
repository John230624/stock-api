<?php

namespace App\Models;

use Database\Factories\StoreFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Magasin de l'entreprise.
 *
 * @property int $id
 * @property string $code
 * @property string $name
 * @property string|null $address
 */
class Store extends Model
{
    /** @use HasFactory<StoreFactory> */
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'address',
    ];

    /**
     * Filtre les magasins dont le code ou le nom contient le texte donné.
     * Sans texte, la requête n'est pas modifiée.
     *
     * @param  Builder<Store>  $query
     */
    public function scopeSearch(Builder $query, ?string $term): void
    {
        if ($term === null || $term === '') {
            return;
        }

        $query->where(function (Builder $query) use ($term): void {
            $query->where('code', 'like', "%{$term}%")
                ->orWhere('name', 'like', "%{$term}%");
        });
    }

    /**
     * Vendeurs affectés à ce magasin.
     *
     * @return HasMany<Seller, $this>
     */
    public function sellers(): HasMany
    {
        return $this->hasMany(Seller::class);
    }

    /**
     * Lignes de stock du magasin, une par article déjà approvisionné.
     *
     * @return HasMany<Stock, $this>
     */
    public function stocks(): HasMany
    {
        return $this->hasMany(Stock::class);
    }
}
