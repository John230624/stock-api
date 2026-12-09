<?php

namespace App\Http\Requests\Article;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Valide la création d'un article. Le prix est un entier en centimes de dollar US.
 */
class CreateArticleRequest extends FormRequest
{
    /** Prix maximal accepté, en centimes (10 000 000,00 $). */
    public const int MAX_PRICE = 1_000_000_000;

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'sku' => ['required', 'string', 'max:64', 'unique:articles,sku'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'price' => ['required', 'integer', 'min:0', 'max:'.self::MAX_PRICE],
        ];
    }
}
