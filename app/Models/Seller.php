<?php

namespace App\Models;

use Database\Factories\SellerFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

/**
 * Vendeur affecté à un magasin. C'est aussi l'utilisateur authentifié de l'API :
 * il se connecte avec son e-mail et son mot de passe, et reçoit un jeton Sanctum.
 *
 * @property int $id
 * @property int $store_id
 * @property string $first_name
 * @property string $last_name
 * @property string $email
 * @property string|null $password Haché ; null = le vendeur ne peut pas se connecter.
 * @property bool $is_active
 */
class Seller extends Authenticatable
{
    use HasApiTokens;

    /** @use HasFactory<SellerFactory> */
    use HasFactory;

    protected $fillable = [
        'store_id',
        'first_name',
        'last_name',
        'email',
        'password',
        'is_active',
    ];

    /**
     * Le mot de passe, même haché, ne doit jamais apparaître dans une réponse.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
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
            // Haché automatiquement à l'enregistrement.
            'password' => 'hashed',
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
