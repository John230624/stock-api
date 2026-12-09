<?php

namespace App\Http\Requests\Store;

use App\Models\Store;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Valide la modification partielle d'un magasin : seuls les champs envoyés sont contrôlés.
 */
class UpdateStoreRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Store $store */
        $store = $this->route('store');

        return [
            // Le code doit rester unique, en ignorant le magasin en cours de modification.
            'code' => ['sometimes', 'required', 'string', 'max:50', Rule::unique('stores', 'code')->ignore($store)],
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'address' => ['sometimes', 'nullable', 'string', 'max:255'],
        ];
    }
}
