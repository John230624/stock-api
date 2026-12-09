<?php

namespace App\Models;

use Database\Factories\SellerFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Vendeur affecté à un magasin.
 *
 * @property int $id
 * @property int $store_id
 * @property string $first_name
 * @property string $last_name
 * @property string $email
 * @property bool $is_active
 */
class Seller extends Model
{
    /** @use HasFactory<SellerFactory> */
    use HasFactory;

    protected $fillable = [
        'store_id',
        'first_name',
        'last_name',
        'email',
        'is_active',
    ];

    /**
     * Valeurs par défaut, alignées sur celles de la migration, pour que le modèle
     * soit cohérent avant même d'être relu depuis la base.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_active' => true,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /**
     * Filtre les vendeurs dont le prénom, le nom ou l'e-mail contient le texte donné.
     * Sans texte, la requête n'est pas modifiée.
     *
     * @param  Builder<Seller>  $query
     */
    public function scopeSearch(Builder $query, ?string $term): void
    {
        if ($term === null || $term === '') {
            return;
        }

        $query->where(function (Builder $query) use ($term): void {
            $query->where('first_name', 'like', "%{$term}%")
                ->orWhere('last_name', 'like', "%{$term}%")
                ->orWhere('email', 'like', "%{$term}%");
        });
    }

    /**
     * Magasin auquel le vendeur est affecté.
     *
     * @return BelongsTo<Store, $this>
     */
    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    /**
     * Indique si le vendeur peut agir sur le stock du magasin donné :
     * il doit être actif et affecté à ce magasin.
     */
    public function canOperateOn(int $storeId): bool
    {
        return $this->is_active && $this->store_id === $storeId;
    }
}
