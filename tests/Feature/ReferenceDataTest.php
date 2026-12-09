<?php

namespace Tests\Feature;

use App\Data\SupplyStockData;
use App\Models\Article;
use App\Models\Seller;
use App\Models\Store;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Référentiel : magasins, vendeurs et articles (création, modification, filtres).
 */
class ReferenceDataTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAsSeller();
    }

    #[Test]
    public function un_magasin_est_cree_puis_retrouve_par_recherche(): void
    {
        $this->postJson('/api/stores', ['code' => 'CTN-02', 'name' => 'Cotonou Xwlacodji'])
            ->assertCreated()
            ->assertJsonPath('data.code', 'CTN-02')
            ->assertJsonPath('data.address', null);

        Store::factory()->create(['code' => 'ZZZ-99', 'name' => 'Autre']);

        // Terme absent des noms générés par la factory (« Magasin <ville> ») : résultat déterministe.
        $this->getJson('/api/stores?search=Xwlacodji')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.code', 'CTN-02');
    }

    #[Test]
    public function un_code_de_magasin_deja_utilise_est_refuse(): void
    {
        Store::factory()->create(['code' => 'CTN-01']);

        $this->postJson('/api/stores', ['code' => 'CTN-01', 'name' => 'Doublon'])
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'VALIDATION_FAILED')
            ->assertJsonStructure(['error' => ['details' => ['code']]]);
    }

    #[Test]
    public function un_magasin_peut_garder_son_propre_code_lors_d_une_modification(): void
    {
        $store = Store::factory()->create(['code' => 'CTN-01']);

        $this->patchJson("/api/stores/{$store->id}", ['code' => 'CTN-01', 'name' => 'Nouveau nom'])
            ->assertOk()
            ->assertJsonPath('data.name', 'Nouveau nom');
    }

    #[Test]
    public function un_vendeur_est_actif_par_defaut_et_rattache_a_son_magasin(): void
    {
        $store = Store::factory()->create();

        $this->postJson('/api/sellers', [
            'store_id' => $store->id,
            'first_name' => 'Awa',
            'last_name' => 'Dossou',
            'email' => 'awa@demo.test',
            'password' => 'motdepasse1',
        ])
            ->assertCreated()
            ->assertJsonPath('data.is_active', true)
            ->assertJsonPath('data.store.id', $store->id)
            ->assertJsonMissingPath('data.password');
    }

    #[Test]
    public function un_mot_de_passe_trop_faible_est_refuse(): void
    {
        $this->postJson('/api/sellers', [
            'store_id' => Store::factory()->create()->id,
            'first_name' => 'Awa',
            'last_name' => 'Dossou',
            'email' => 'awa@demo.test',
            'password' => 'court',
        ])
            ->assertStatus(422)
            ->assertJsonStructure(['error' => ['details' => ['password']]]);
    }

    #[Test]
    public function les_vendeurs_se_filtrent_par_magasin_et_par_statut(): void
    {
        $store = Store::factory()->create();
        Seller::factory()->for($store)->create();
        Seller::factory()->for($store)->inactive()->create();
        Seller::factory()->create();

        $this->getJson("/api/sellers?store_id={$store->id}")
            ->assertOk()
            ->assertJsonPath('meta.total', 2);

        $this->getJson("/api/sellers?store_id={$store->id}&is_active=0")
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.is_active', false);
    }

    #[Test]
    public function un_vendeur_peut_etre_desactive(): void
    {
        $seller = Seller::factory()->create();

        $this->patchJson("/api/sellers/{$seller->id}", ['is_active' => false])
            ->assertOk()
            ->assertJsonPath('data.is_active', false);
    }

    #[Test]
    public function un_article_est_cree_avec_un_prix_entier_en_centimes(): void
    {
        $this->postJson('/api/articles', ['sku' => 'RIZ-25KG', 'name' => 'Riz 25 kg', 'price' => 3250])
            ->assertCreated()
            ->assertJsonPath('data.price', 3250)
            ->assertJsonPath('data.currency', 'USD');

        $this->postJson('/api/articles', ['sku' => 'RIZ-5KG', 'name' => 'Riz 5 kg', 'price' => 12.5])
            ->assertStatus(422)
            ->assertJsonStructure(['error' => ['details' => ['price']]]);
    }

    #[Test]
    public function les_articles_se_filtrent_par_fourchette_de_prix(): void
    {
        Article::factory()->create(['price' => 100]);
        Article::factory()->create(['price' => 500]);
        Article::factory()->create(['price' => 900]);

        $this->getJson('/api/articles?min_price=200&max_price=900')
            ->assertOk()
            ->assertJsonPath('meta.total', 2);

        $this->getJson('/api/articles?min_price=500&max_price=100')
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'VALIDATION_FAILED');
    }

    #[Test]
    public function la_suppression_n_est_pas_exposee(): void
    {
        $store = Store::factory()->create();

        $this->deleteJson("/api/stores/{$store->id}")
            ->assertStatus(405)
            ->assertJsonPath('error.code', 'METHOD_NOT_ALLOWED');
    }

    #[Test]
    public function la_page_d_accueil_presente_l_api(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('API REST de gestion de stock')
            ->assertSee('/api/stock-operations/transfer');
    }

    #[Test]
    public function le_tableau_de_bord_affiche_les_alertes_et_le_stock_du_magasin_choisi(): void
    {
        $stores = Store::factory()->count(2)->create();
        $article = Article::factory()->create(['name' => 'Riz parfumé']);
        $stockService = app(StockService::class);
        $stockService->supply(new SupplyStockData($stores[1]->id, $article->id, 2));
        $stockService->setLowStockThreshold($stores[1]->id, $article->id, 5);

        $this->get("/?store={$stores[1]->id}")
            ->assertOk()
            ->assertViewHas('selectedStore', fn (Store $store) => $store->is($stores[1]))
            ->assertViewHas('kpis', fn (array $kpis) => $kpis['lowStocks'] === 1)
            ->assertSee('Riz parfumé')
            ->assertSee('Sous le seuil');
    }
}
