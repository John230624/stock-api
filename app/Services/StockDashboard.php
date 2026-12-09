<?php

namespace App\Services;

use App\Models\Article;
use App\Models\Seller;
use App\Models\Stock;
use App\Models\Store;
use Illuminate\Database\Eloquent\Collection;

/**
 * Lectures du tableau de bord de la page d'accueil.
 *
 * Elles réutilisent les scopes des modèles, donc les mêmes règles que l'API
 * (par exemple « sous le seuil » = quantity < low_stock_threshold).
 */
final class StockDashboard
{
    /**
     * Indicateurs globaux.
     *
     * @return array{stores: int, articles: int, activeSellers: int, lowStocks: int}
     */
    public function kpis(): array
    {
        return [
            'stores' => Store::query()->count(),
            'articles' => Article::query()->count(),
            'activeSellers' => Seller::query()->where('is_active', true)->count(),
            'lowStocks' => Stock::query()->belowThreshold()->count(),
        ];
    }

    /**
     * Stocks sous leur seuil, du manque le plus important au plus faible.
     *
     * @return Collection<int, Stock>
     */
    public function lowStocks(int $limit = 8): Collection
    {
        return Stock::query()
            ->with(['store', 'article'])
            ->belowThreshold()
            ->orderByShortage()
            ->limit($limit)
            ->get();
    }

    /**
     * Magasins proposés dans le sélecteur, par ordre alphabétique.
     *
     * @return Collection<int, Store>
     */
    public function stores(): Collection
    {
        return Store::query()->orderBy('name')->get(['id', 'code', 'name']);
    }

    /**
     * Stock complet d'un magasin, article par article.
     *
     * @return Collection<int, Stock>
     */
    public function storeStocks(?Store $store): Collection
    {
        if ($store === null) {
            return new Collection;
        }

        return $store->stocks()->with('article')->orderBy('article_id')->get();
    }
}
