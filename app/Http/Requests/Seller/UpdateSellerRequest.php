<?php

namespace App\Http\Requests\Seller;

use App\Models\Seller;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Valide la modification partielle d'un vendeur : seuls les champs envoyés sont contrôlés.
 *
 * Changer store_id réaffecte le vendeur. Son historique reste juste, car chaque
 * mouvement enregistre son propre magasin.
 */
class UpdateSellerRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Seller $seller */
        $seller = $this->route('seller');

        return [
            'store_id' => ['sometimes', 'required', 'integer', 'exists:stores,id'],
            'first_name' => ['sometimes', 'required', 'string', 'max:100'],
            'last_name' => ['sometimes', 'required', 'string', 'max:100'],
            'email' => ['sometimes', 'required', 'email', 'max:255', Rule::unique('sellers', 'email')->ignore($seller)],
            'password' => ['sometimes', 'required', 'string', Password::min(8)->letters()->numbers()],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
