<?php

namespace Tests\Feature;

use App\Data\SellStockData;
use App\Data\SupplyStockData;
use App\Data\TransferStockData;
use App\Models\Article;
use App\Models\Seller;
use App\Models\Store;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Endpoints de consultation : stock d'un magasin, historique, seuils et alertes.
 */
class StockQueryTest extends TestCase
{
    use RefreshDatabase;

    private StockService $stockService;

    private Store $store;

    private Article $article;

    private Seller $seller;

    protected function setUp(): void
    {
        parent::setUp();

        $this->stockService = app(StockService::class);
        $this->store = Store::factory()->create();
        $this->article = Article::factory()->create();
        $this->seller = $this->actingAsSeller(Seller::factory()->for($this->store)->create());
    }

    #[Test]
    public function le_stock_d_un_magasin_est_pagine_et_inclut_l_article(): void
    {
        $this->supply($this->store, $this->article, 8);
        $this->supply($this->store, Article::factory()->create(), 3);

        $this->getJson("/api/stores/{$this->store->id}/stocks?per_page=1")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('meta.per_page', 1)
            ->assertJsonPath('data.0.article.sku', $this->article->sku)
            ->assertJsonPath('data.0.quantity', 8);
    }

    #[Test]
    public function le_stock_d_un_magasin_se_filtre_par_texte_et_par_alerte(): void
    {
        $other = Article::factory()->create(['sku' => 'ZZZ-UNIQUE']);
        $this->supply($this->store, $this->article, 8);
        $this->supply($this->store, $other, 1);
        $this->stockService->setLowStockThreshold($this->store->id, $other->id, 5);

        $this->getJson("/api/stores/{$this->store->id}/stocks?search=ZZZ")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.article.id', $other->id);

        $this->getJson("/api/stores/{$this->store->id}/stocks?low_stock=1")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.is_low_stock', true);
    }

    #[Test]
    public function un_seuil_peut_etre_fixe_avant_le_premier_approvisionnement(): void
    {
        $this->putJson("/api/stores/{$this->store->id}/articles/{$this->article->id}/low-stock-threshold", [
            'low_stock_threshold' => 4,
        ])
            ->assertOk()
            ->assertJsonPath('data.quantity', 0)
            ->assertJsonPath('data.low_stock_threshold', 4)
            ->assertJsonPath('data.is_low_stock', true);
    }

    #[Test]
    public function un_seuil_negatif_est_refuse(): void
    {
        $this->putJson("/api/stores/{$this->store->id}/articles/{$this->article->id}/low-stock-threshold", [
            'low_stock_threshold' => -1,
        ])
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'VALIDATION_FAILED');
    }

    #[Test]
    public function les_stocks_bas_sont_listes_du_manque_le_plus_grand_au_plus_petit(): void
    {
        $otherStore = Store::factory()->create();
        $this->supply($this->store, $this->article, 4);   // seuil 5 : manque 1
        $this->supply($otherStore, $this->article, 1);    // seuil 10 : manque 9
        $this->supply(Store::factory()->create(), $this->article, 50); // seuil 0 : pas d'alerte
        $this->stockService->setLowStockThreshold($this->store->id, $this->article->id, 5);
        $this->stockService->setLowStockThreshold($otherStore->id, $this->article->id, 10);

        $this->getJson('/api/stocks/low')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.store.id', $otherStore->id)
            ->assertJsonPath('data.1.store.id', $this->store->id);

        $this->getJson("/api/stocks/low?store_id={$this->store->id}")
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    #[Test]
    public function l_historique_d_un_article_retrace_qui_a_fait_quoi_et_quand(): void
    {
        $destination = Store::factory()->create();
        $this->supply($this->store, $this->article, 10);
        $this->stockService->sell(new SellStockData($this->store->id, $this->article->id, 3, $this->seller->id));
        $this->stockService->transfer(new TransferStockData($this->store->id, $destination->id, $this->article->id, 2));

        // Trois mouvements seulement : l'entrée du transfert concerne l'autre magasin.
        $response = $this->getJson("/api/stores/{$this->store->id}/articles/{$this->article->id}/movements?order=asc")
            ->assertOk()
            ->assertJsonCount(3, 'data');

        $response
            ->assertJsonPath('data.0.operation.type', 'supply')
            ->assertJsonPath('data.0.stock_after', 10)
            ->assertJsonPath('data.1.operation.type', 'sale')
            ->assertJsonPath('data.1.operation.seller.id', $this->seller->id)
            ->assertJsonPath('data.1.stock_after', 7)
            ->assertJsonPath('data.2.operation.type', 'transfer')
            ->assertJsonPath('data.2.type', 'out')
            ->assertJsonPath('data.2.stock_after', 5);

        $this->assertNotNull($response->json('data.0.operation.created_at'));
    }

    #[Test]
    public function l_historique_se_filtre_par_type_d_operation_et_par_sens(): void
    {
        $this->supply($this->store, $this->article, 10);
        $this->stockService->sell(new SellStockData($this->store->id, $this->article->id, 1, $this->seller->id));

        $url = "/api/stores/{$this->store->id}/articles/{$this->article->id}/movements";

        $this->getJson("{$url}?operation_type=sale")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.operation.type', 'sale');

        $this->getJson("{$url}?type=in")
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.type', 'in');

        $this->getJson("{$url}?type=sideways")
            ->assertStatus(422)
            ->assertJsonStructure(['error' => ['details' => ['type']]]);
    }

    #[Test]
    public function le_detail_d_un_transfert_montre_ses_deux_mouvements(): void
    {
        $destination = Store::factory()->create();
        $this->supply($this->store, $this->article, 5);
        $operation = $this->stockService->transfer(
            new TransferStockData($this->store->id, $destination->id, $this->article->id, 5),
        );

        $this->getJson("/api/stock-operations/{$operation->id}")
            ->assertOk()
            ->assertJsonPath('data.type', 'transfer')
            ->assertJsonPath('data.movements.0.store_id', $this->store->id)
            ->assertJsonPath('data.movements.1.store_id', $destination->id);
    }

    #[Test]
    public function une_ressource_inexistante_renvoie_une_erreur_404_au_format_commun(): void
    {
        $this->getJson('/api/stores/999999/stocks')
            ->assertNotFound()
            ->assertExactJson([
                'error' => [
                    'code' => 'NOT_FOUND',
                    'message' => 'Ressource introuvable.',
                    'details' => [],
                ],
            ]);

        $this->getJson('/api/stock-operations/pas-un-uuid')
            ->assertNotFound()
            ->assertJsonPath('error.code', 'NOT_FOUND');
    }

    #[Test]
    public function une_taille_de_page_hors_limites_est_refusee(): void
    {
        $this->getJson("/api/stores/{$this->store->id}/stocks?per_page=1000")
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'VALIDATION_FAILED');
    }

    private function supply(Store $store, Article $article, int $quantity): void
    {
        $this->stockService->supply(new SupplyStockData($store->id, $article->id, $quantity));
    }
}
