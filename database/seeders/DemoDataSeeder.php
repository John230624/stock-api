<?php

namespace Database\Seeders;

use App\Data\SellStockData;
use App\Data\SupplyStockData;
use App\Data\TransferStockData;
use App\Models\Article;
use App\Models\Seller;
use App\Models\Store;
use App\Services\StockService;
use Illuminate\Database\Seeder;

/**
 * Données de démonstration, fixes et reproductibles.
 *
 * Sur une base fraîche, les identifiants sont donc connus d'avance :
 * magasins 1 à 3, vendeurs 1 à 6, articles 1 à 6. La collection Bruno s'appuie dessus.
 *
 * Tous les vendeurs de démonstration ont le mot de passe DEMO_PASSWORD
 * (par exemple awa.dossou@demo.test / demo1234). À ne jamais utiliser hors démonstration.
 *
 * Le stock initial passe par le StockService, et non par des insertions directes :
 * chaque quantité a ainsi un historique cohérent (opérations et mouvements),
 * exactement comme en fonctionnement réel.
 */
class DemoDataSeeder extends Seeder
{
    public const string DEMO_PASSWORD = 'demo1234';

    public function __construct(private readonly StockService $stock) {}

    public function run(): void
    {
        [$cotonou, $portoNovo, $parakou] = $this->createStores();
        $sellers = $this->createSellers($cotonou, $portoNovo, $parakou);
        $articles = $this->createArticles();

        $this->stockStores($cotonou, $portoNovo, $parakou, $articles);
        $this->setThresholds($cotonou, $portoNovo, $parakou, $articles);
        $this->recordActivity($cotonou, $portoNovo, $articles, $sellers);
    }

    /**
     * @return array{Store, Store, Store}
     */
    private function createStores(): array
    {
        return [
            Store::query()->create(['code' => 'CTN-01', 'name' => 'Cotonou Centre', 'address' => 'Avenue Steinmetz, Cotonou']),
            Store::query()->create(['code' => 'PNV-01', 'name' => 'Porto-Novo Marché', 'address' => 'Rue du Grand Marché, Porto-Novo']),
            Store::query()->create(['code' => 'PRK-01', 'name' => 'Parakou Gare', 'address' => null]),
        ];
    }

    /**
     * @return array<string, Seller> Vendeurs indexés par un alias lisible.
     */
    private function createSellers(Store $cotonou, Store $portoNovo, Store $parakou): array
    {
        $rows = [
            'awa' => [$cotonou, 'Awa', 'Dossou', 'awa.dossou@demo.test', true],
            'koffi' => [$cotonou, 'Koffi', 'Mensah', 'koffi.mensah@demo.test', true],
            'nadia' => [$portoNovo, 'Nadia', 'Adjovi', 'nadia.adjovi@demo.test', true],
            'serge' => [$portoNovo, 'Serge', 'Houngbo', 'serge.houngbo@demo.test', true],
            'ibrahim' => [$parakou, 'Ibrahim', 'Sanni', 'ibrahim.sanni@demo.test', true],
            // Vendeur désactivé : permet de montrer le refus d'une vente par un compte inactif.
            'paul' => [$parakou, 'Paul', 'Agbo', 'paul.agbo@demo.test', false],
        ];

        $sellers = [];

        foreach ($rows as $alias => [$store, $firstName, $lastName, $email, $isActive]) {
            $sellers[$alias] = Seller::query()->create([
                'store_id' => $store->id,
                'first_name' => $firstName,
                'last_name' => $lastName,
                'email' => $email,
                'password' => self::DEMO_PASSWORD,
                'is_active' => $isActive,
            ]);
        }

        return $sellers;
    }

    /**
     * @return array<string, Article> Articles indexés par SKU.
     */
    private function createArticles(): array
    {
        // Prix en centimes de dollar US.
        $rows = [
            ['RIZ-25KG', 'Riz parfumé 25 kg', 'Sac de riz long grain.', 3_250],
            ['HUILE-5L', 'Huile végétale 5 L', null, 1_190],
            ['SUCRE-1KG', 'Sucre en poudre 1 kg', null, 150],
            ['LAIT-400G', 'Lait en poudre 400 g', 'Boîte métallique refermable.', 520],
            ['SAVON-X6', 'Savon de ménage, lot de 6', null, 340],
            ['EAU-1.5L-X6', 'Eau minérale 1,5 L, pack de 6', null, 410],
        ];

        $articles = [];

        foreach ($rows as [$sku, $name, $description, $price]) {
            $articles[$sku] = Article::query()->create([
                'sku' => $sku,
                'name' => $name,
                'description' => $description,
                'price' => $price,
            ]);
        }

        return $articles;
    }

    /**
     * Approvisionnements initiaux.
     *
     * @param  array<string, Article>  $articles
     */
    private function stockStores(Store $cotonou, Store $portoNovo, Store $parakou, array $articles): void
    {
        $initialStock = [
            [$cotonou, ['RIZ-25KG' => 40, 'HUILE-5L' => 60, 'SUCRE-1KG' => 200, 'LAIT-400G' => 80, 'SAVON-X6' => 50, 'EAU-1.5L-X6' => 120]],
            [$portoNovo, ['RIZ-25KG' => 15, 'HUILE-5L' => 25, 'SUCRE-1KG' => 90, 'LAIT-400G' => 6, 'EAU-1.5L-X6' => 40]],
            [$parakou, ['RIZ-25KG' => 8, 'HUILE-5L' => 12, 'SUCRE-1KG' => 30]],
        ];

        foreach ($initialStock as [$store, $quantities]) {
            foreach ($quantities as $sku => $quantity) {
                $this->stock->supply(new SupplyStockData(
                    storeId: $store->id,
                    articleId: $articles[$sku]->id,
                    quantity: $quantity,
                    reason: 'Stock initial',
                ));
            }
        }
    }

    /**
     * Seuils d'alerte. Certains stocks sont volontairement sous leur seuil,
     * pour que l'endpoint des alertes ait quelque chose à montrer.
     *
     * @param  array<string, Article>  $articles
     */
    private function setThresholds(Store $cotonou, Store $portoNovo, Store $parakou, array $articles): void
    {
        $thresholds = [
            [$cotonou, 'RIZ-25KG', 10],
            [$cotonou, 'LAIT-400G', 20],
            [$portoNovo, 'LAIT-400G', 10],   // 6 en stock : alerte
            [$portoNovo, 'RIZ-25KG', 20],    // 15 en stock : alerte
            [$parakou, 'RIZ-25KG', 10],      // 8 en stock : alerte
            [$parakou, 'SAVON-X6', 5],       // jamais approvisionné : alerte
        ];

        foreach ($thresholds as [$store, $sku, $threshold]) {
            $this->stock->setLowStockThreshold($store->id, $articles[$sku]->id, $threshold);
        }
    }

    /**
     * Quelques ventes et un transfert, pour que l'historique ne soit pas vide.
     *
     * @param  array<string, Article>  $articles
     * @param  array<string, Seller>  $sellers
     */
    private function recordActivity(Store $cotonou, Store $portoNovo, array $articles, array $sellers): void
    {
        $this->stock->sell(new SellStockData($cotonou->id, $articles['RIZ-25KG']->id, 3, $sellers['awa']->id));
        $this->stock->sell(new SellStockData($cotonou->id, $articles['HUILE-5L']->id, 5, $sellers['koffi']->id));
        $this->stock->sell(new SellStockData($portoNovo->id, $articles['SUCRE-1KG']->id, 12, $sellers['nadia']->id));

        $this->stock->transfer(new TransferStockData(
            sourceStoreId: $cotonou->id,
            destinationStoreId: $portoNovo->id,
            articleId: $articles['HUILE-5L']->id,
            quantity: 10,
            sellerId: $sellers['koffi']->id,
            reason: 'Rééquilibrage hebdomadaire',
        ));
    }
}
