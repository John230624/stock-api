<?php

namespace App\Models;

use App\Enums\StockOperationType;
use App\Models\Concerns\IsImmutable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Opération métier sur le stock : approvisionnement, vente ou transfert.
 *
 * L'identifiant est un UUID généré par l'application, ce qui permet de le
 * connaître avant l'insertion et de ne pas exposer un compteur séquentiel.
 *
 * @property string $id
 * @property StockOperationType $type
 * @property int|null $seller_id
 * @property string|null $reason
 * @property Carbon $created_at
 */
class StockOperation extends Model
{
    use HasUuids;
    use IsImmutable;

    protected $fillable = [
        'type',
        'seller_id',
        'reason',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => StockOperationType::class,
        ];
    }

    /**
     * Vendeur à l'origine de l'opération, s'il est connu.
     *
     * @return BelongsTo<Seller, $this>
     */
    public function seller(): BelongsTo
    {
        return $this->belongsTo(Seller::class);
    }

    /**
     * Mouvements de stock produits par l'opération.
     *
     * @return HasMany<StockMovement, $this>
     */
    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class, 'operation_id')->orderBy('id');
    }
}
