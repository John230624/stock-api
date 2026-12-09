<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Base des requêtes de liste : valide la pagination de façon identique sur tous les endpoints.
 *
 * Les paramètres de requête sont validés comme le corps : une valeur invalide
 * (per_page=abc, per_page=10000) donne une erreur 422 explicite au lieu d'être ignorée.
 * Les sous-classes ajoutent leurs filtres via filterRules().
 */
abstract class PaginatedRequest extends FormRequest
{
    /** Taille de page par défaut. */
    public const int DEFAULT_PER_PAGE = 15;

    /** Taille de page maximale, pour éviter les réponses trop lourdes. */
    public const int MAX_PER_PAGE = 100;

    /**
     * Règles des filtres propres à l'endpoint.
     *
     * @return array<string, mixed>
     */
    abstract protected function filterRules(): array;

    /**
     * @return array<string, mixed>
     */
    final public function rules(): array
    {
        return [
            ...$this->filterRules(),
            'per_page' => ['nullable', 'integer', 'min:1', 'max:'.self::MAX_PER_PAGE],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function perPage(): int
    {
        return $this->integer('per_page', self::DEFAULT_PER_PAGE);
    }
}
