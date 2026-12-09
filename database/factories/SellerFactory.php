<?php

namespace Database\Factories;

use App\Models\Seller;
use App\Models\Store;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * @extends Factory<Seller>
 */
class SellerFactory extends Factory
{
    /** Mot de passe des vendeurs de test, haché une seule fois pour accélérer les tests. */
    public const string PASSWORD = 'motdepasse1';

    private static ?string $hashedPassword = null;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'store_id' => Store::factory(),
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'email' => fake()->unique()->safeEmail(),
            'password' => self::$hashedPassword ??= Hash::make(self::PASSWORD),
            'is_active' => true,
        ];
    }

    /**
     * Vendeur désactivé.
     */
    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }
}
