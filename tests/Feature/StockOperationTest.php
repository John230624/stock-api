<?php

namespace Tests\Feature;

use App\Data\SupplyStockData;
use App\Models\Article;
use App\Models\Seller;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Models\StockOperation;
use App\Models\Store;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Opérations de stock via l'API : cas nominaux et, surtout, cas de refus.
 *
 * Pour chaque refus, on vérifie trois choses : le code HTTP, le code d'erreur
 * stable, et l'absence d'effet de bord (stock inchangé, aucun historique écrit).
 */
class StockOperationTest extends TestCase
{
    use RefreshDatabase;

    private Store $store;

    private Article $article;

    private Seller $seller;

    protected function setUp(): void
    {
        parent::setUp();

        $this->store = Store::factory()->create();
        $this->article = Article::factory()->create();
        $this->seller = $this->actingAsSeller(Seller::factory()->for($this->store)->create());
    }

    #[Test]
    public function un_approvisionnement_cree_le_stock_et_trace_le_mouvement(): void
    {
        $response = $this->postJson('/api/stock-operations/supply', [
            'store_id' => $this->store->id,
            'article_id' => $this->article->id,
            'quantity' => 10,
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.type', 'supply')
            ->assertJsonPath('data.movements.0.type', 'in')
            ->assertJsonPath('data.movements.0.quantity', 10)
            ->assertJsonPath('data.movements.0.stock_after', 10);

        $this->assertSame(10, $this->quantityOf($this->store));
    }

    #[Test]
    public function une_vente_diminue_le_stock(): void
    {
        $this->supply($this->store, 10);

        $this->postJson('/api/stock-operations/sale', [
            'store_id' => $this->store->id,
            'article_id' => $this->article->id,
            'quantity' => 4,
        ])
            ->assertCreated()
            ->assertJsonPath('data.seller.id', $this->seller->id)
            ->assertJsonPath('data.movements.0.stock_after', 6);

        $this->assertSame(6, $this->quantityOf($this->store));
    }

    #[Test]
    public function une_vente_superieure_au_stock_est_refusee_sans_effet(): void
    {
        $this->supply($this->store, 3);
        $operationsBefore = StockOperation::query()->count();

        $this->postJson('/api/stock-operations/sale', [
            'store_id' => $this->store->id,
            'article_id' => $this->article->id,
            'quantity' => 5,
        ])
            ->assertStatus(409)
            ->assertJsonPath('error.code', 'INSUFFICIENT_STOCK')
            ->assertJsonPath('error.details.requested', 5)
            ->assertJsonPath('error.details.available', 3);

        $this->assertSame(3, $this->quantityOf($this->store));
        $this->assertSame($operationsBefore, StockOperation::query()->count());
    }

    #[Test]
    public function une_vente_par_un_vendeur_d_un_autre_magasin_est_refusee(): void
    {
        $this->supply($this->store, 10);
        $this->actingAsSeller(); // vendeur affecté à un autre magasin

        $this->postJson('/api/stock-operations/sale', [
            'store_id' => $this->store->id,
            'article_id' => $this->article->id,
            'quantity' => 1,
        ])
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'SELLER_NOT_ALLOWED')
            ->assertJsonPath('error.details.reason', 'not_assigned_to_store');

        $this->assertSame(10, $this->quantityOf($this->store));
    }

    #[Test]
    public function une_vente_par_un_vendeur_desactive_est_refusee(): void
    {
        $this->supply($this->store, 10);
        $this->actingAsSeller(Seller::factory()->for($this->store)->inactive()->create());

        $this->postJson('/api/stock-operations/sale', [
            'store_id' => $this->store->id,
            'article_id' => $this->article->id,
            'quantity' => 1,
        ])
            ->assertStatus(422)
            ->assertJsonPath('error.details.reason', 'inactive');
    }

    #[Test]
    public function un_transfert_deplace_le_stock_en_une_seule_operation(): void
    {
        $destination = Store::factory()->create();
        $this->supply($this->store, 10);

        $this->postJson('/api/stock-operations/transfer', [
            'source_store_id' => $this->store->id,
            'destination_store_id' => $destination->id,
            'article_id' => $this->article->id,
            'quantity' => 7,
        ])
            ->assertCreated()
            ->assertJsonPath('data.type', 'transfer')
            ->assertJsonCount(2, 'data.movements')
            ->assertJsonPath('data.movements.0.type', 'out')
            ->assertJsonPath('data.movements.0.stock_after', 3)
            ->assertJsonPath('data.movements.1.type', 'in')
            ->assertJsonPath('data.movements.1.stock_after', 7);

        $this->assertSame(3, $this->quantityOf($this->store));
        $this->assertSame(7, $this->quantityOf($destination));
    }

    #[Test]
    public function un_transfert_impossible_ne_modifie_aucun_des_deux_stocks(): void
    {
        $destination = Store::factory()->create();
        $this->supply($this->store, 2);
        $this->supply($destination, 5);
        $movementsBefore = StockMovement::query()->count();

        $this->postJson('/api/stock-operations/transfer', [
            'source_store_id' => $this->store->id,
            'destination_store_id' => $destination->id,
            'article_id' => $this->article->id,
            'quantity' => 3,
        ])
            ->assertStatus(409)
            ->assertJsonPath('error.code', 'INSUFFICIENT_STOCK');

        $this->assertSame(2, $this->quantityOf($this->store));
        $this->assertSame(5, $this->quantityOf($destination));
        $this->assertSame($movementsBefore, StockMovement::query()->count());
    }

    #[Test]
    public function un_transfert_vers_le_meme_magasin_est_refuse_par_la_validation(): void
    {
        $this->postJson('/api/stock-operations/transfer', [
            'source_store_id' => $this->store->id,
            'destination_store_id' => $this->store->id,
            'article_id' => $this->article->id,
            'quantity' => 1,
        ])
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'VALIDATION_FAILED')
            ->assertJsonStructure(['error' => ['details' => ['destination_store_id']]]);
    }

    #[Test]
    public function une_quantite_nulle_ou_negative_est_refusee(): void
    {
        foreach ([0, -5] as $quantity) {
            $this->postJson('/api/stock-operations/supply', [
                'store_id' => $this->store->id,
                'article_id' => $this->article->id,
                'quantity' => $quantity,
            ])
                ->assertStatus(422)
                ->assertJsonPath('error.code', 'VALIDATION_FAILED');
        }
    }

    #[Test]
    public function le_vendeur_enregistre_est_celui_du_jeton_et_non_un_champ_de_la_requete(): void
    {
        $this->supply($this->store, 10);
        $other = Seller::factory()->for($this->store)->create();

        // Un seller_id glissé dans le corps est ignoré : il ne fait pas partie des champs validés.
        $this->postJson('/api/stock-operations/sale', [
            'store_id' => $this->store->id,
            'article_id' => $this->article->id,
            'quantity' => 1,
            'seller_id' => $other->id,
        ])
            ->assertCreated()
            ->assertJsonPath('data.seller.id', $this->seller->id);
    }

    #[Test]
    public function un_approvisionnement_par_un_vendeur_d_un_autre_magasin_est_refuse(): void
    {
        $this->actingAsSeller();

        $this->postJson('/api/stock-operations/supply', [
            'store_id' => $this->store->id,
            'article_id' => $this->article->id,
            'quantity' => 5,
        ])
            ->assertStatus(422)
            ->assertJsonPath('error.code', 'SELLER_NOT_ALLOWED');

        $this->assertSame(0, $this->quantityOf($this->store));
    }

    #[Test]
    public function une_operation_sans_jeton_est_refusee(): void
    {
        $this->app['auth']->forgetGuards();

        $this->withHeaders(['Authorization' => ''])
            ->postJson('/api/stock-operations/supply', [
                'store_id' => $this->store->id,
                'article_id' => $this->article->id,
                'quantity' => 5,
            ])
            ->assertUnauthorized()
            ->assertJsonPath('error.code', 'UNAUTHENTICATED');

        $this->assertSame(0, StockOperation::query()->count());
    }

    /**
     * Approvisionne directement via le service, pour préparer un état initial.
     */
    private function supply(Store $store, int $quantity): void
    {
        app(StockService::class)->supply(new SupplyStockData(
            storeId: $store->id,
            articleId: $this->article->id,
            quantity: $quantity,
        ));
    }

    private function quantityOf(Store $store): int
    {
        return (int) Stock::query()
            ->forStoreArticle($store->id, $this->article->id)
            ->value('quantity');
    }
}
