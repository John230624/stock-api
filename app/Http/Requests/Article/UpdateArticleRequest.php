<?php

namespace App\Http\Requests\Article;

use App\Models\Article;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Valide la modification partielle d'un article : seuls les champs envoyés sont contrôlés.
 */
class UpdateArticleRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Article $article */
        $article = $this->route('article');

        return [
            'sku' => ['sometimes', 'required', 'string', 'max:64', Rule::unique('articles', 'sku')->ignore($article)],
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'price' => ['sometimes', 'required', 'integer', 'min:0', 'max:'.CreateArticleRequest::MAX_PRICE],
        ];
    }
}
