<?php

namespace Tests\Unit;

use App\Exceptions\Domain\InsufficientStockException;
use App\Exceptions\Domain\SellerNotAllowedException;
use App\Models\Seller;
use App\Models\Stock;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Règles métier portées par les modèles et les exceptions, testées sans base de données.
 */
class DomainRulesTest extends TestCase
{
    #[Test]
    public function un_vendeur_actif_ne_peut_agir_que_sur_son_magasin(): void
    {
        $seller = $this->seller(storeId: 1, isActive: true);

        $this->assertTrue($seller->canOperateOn(1));
        $this->assertFalse($seller->canOperateOn(2));
    }

    #[Test]
    public function un_vendeur_desactive_ne_peut_agir_nulle_part(): void
    {
        $this->assertFalse($this->seller(storeId: 1, isActive: false)->canOperateOn(1));
    }

    #[Test]
    public function le_refus_d_un_vendeur_indique_sa_cause(): void
    {
        $outsider = SellerNotAllowedException::for($this->seller(storeId: 2, isActive: true), 1);
        $inactive = SellerNotAllowedException::for($this->seller(storeId: 1, isActive: false), 1);

        $this->assertSame('not_assigned_to_store', $outsider->details()['reason']);
        $this->assertSame('inactive', $inactive->details()['reason']);
        $this->assertSame(422, $outsider->httpStatus());
    }

    #[Test]
    public function un_stock_insuffisant_est_un_conflit_avec_l_etat_courant(): void
    {
        $exception = new InsufficientStockException(storeId: 1, articleId: 2, requested: 5, available: 3);

        $this->assertSame(409, $exception->httpStatus());
        $this->assertSame('INSUFFICIENT_STOCK', $exception->errorCode());
        $this->assertSame(['store_id' => 1, 'article_id' => 2, 'requested' => 5, 'available' => 3], $exception->details());
    }

    #[Test]
    public function l_alerte_se_declenche_strictement_sous_le_seuil(): void
    {
        $this->assertTrue($this->stock(quantity: 4, threshold: 5)->isBelowThreshold());
        $this->assertFalse($this->stock(quantity: 5, threshold: 5)->isBelowThreshold());
    }

    #[Test]
    public function un_seuil_a_zero_ne_declenche_jamais_d_alerte(): void
    {
        $this->assertFalse($this->stock(quantity: 0, threshold: 0)->isBelowThreshold());
    }

    private function seller(int $storeId, bool $isActive): Seller
    {
        $seller = new Seller;
        $seller->forceFill(['id' => 10, 'store_id' => $storeId, 'is_active' => $isActive]);

        return $seller;
    }

    private function stock(int $quantity, int $threshold): Stock
    {
        $stock = new Stock;
        $stock->forceFill(['quantity' => $quantity, 'low_stock_threshold' => $threshold]);

        return $stock;
    }
}
