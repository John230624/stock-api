<?php

namespace Tests;

use App\Models\Seller;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Laravel\Sanctum\Sanctum;

abstract class TestCase extends BaseTestCase
{
    /**
     * Authentifie les requêtes suivantes avec le jeton d'un vendeur.
     * Sans vendeur fourni, un vendeur actif est créé dans un nouveau magasin.
     */
    protected function actingAsSeller(?Seller $seller = null): Seller
    {
        $seller ??= Seller::factory()->create();

        Sanctum::actingAs($seller);

        return $seller;
    }
}
