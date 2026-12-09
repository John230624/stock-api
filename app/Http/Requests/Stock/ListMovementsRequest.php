<?php

namespace App\Http\Requests\Stock;

use App\Enums\StockMovementType;
use App\Enums\StockOperationType;
use App\Http\Requests\PaginatedRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

/**
 * Valide les filtres et la pagination de l'historique des mouvements
 * d'un article dans un magasin.
 */
class ListMovementsRequest extends PaginatedRequest
{
    protected function filterRules(): array
    {
        return [
            'type' => ['nullable', Rule::enum(StockMovementType::class)],
            'operation_type' => ['nullable', Rule::enum(StockOperationType::class)],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'order' => ['nullable', Rule::in(['asc', 'desc'])],
        ];
    }

    /**
     * Sens du mouvement : entrée ou sortie.
     */
    public function movementType(): ?StockMovementType
    {
        return $this->enum('type', StockMovementType::class);
    }

    /**
     * Nature de l'opération : approvisionnement, vente ou transfert.
     */
    public function operationType(): ?StockOperationType
    {
        return $this->enum('operation_type', StockOperationType::class);
    }

    /**
     * Début de période, au premier instant de la journée indiquée.
     */
    public function periodStart(): ?Carbon
    {
        return $this->filled('from') ? Carbon::parse($this->validated('from'))->startOfDay() : null;
    }

    /**
     * Fin de période, au dernier instant de la journée indiquée (borne incluse).
     */
    public function periodEnd(): ?Carbon
    {
        return $this->filled('to') ? Carbon::parse($this->validated('to'))->endOfDay() : null;
    }

    /**
     * Ordre chronologique. Par défaut, les mouvements les plus récents d'abord.
     */
    public function order(): string
    {
        return $this->validated('order') ?? 'desc';
    }
}
