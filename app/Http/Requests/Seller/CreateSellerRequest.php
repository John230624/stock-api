<?php

namespace App\Http\Requests\Seller;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

/**
 * Valide la création d'un vendeur.
 */
class CreateSellerRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'store_id' => ['required', 'integer', 'exists:stores,id'],
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', 'unique:sellers,email'],
            // Au moins 8 caractères, dont une lettre et un chiffre.
            'password' => ['required', 'string', Password::min(8)->letters()->numbers()],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
