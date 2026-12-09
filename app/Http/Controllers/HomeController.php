<?php

namespace App\Http\Controllers;

use App\Services\StockDashboard;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * Page d'accueil : présentation de l'API, tableau de bord et référence des endpoints.
 *
 * Le tableau de bord est calculé côté serveur : l'API exige un jeton,
 * que la page n'a pas à manipuler.
 */
class HomeController extends Controller
{
    /**
     * GET /?store={id}
     *
     * Le paramètre « store » choisit le magasin affiché. Absent ou inconnu,
     * le premier magasin par ordre alphabétique est affiché.
     */
    public function __invoke(Request $request, StockDashboard $dashboard): View
    {
        $stores = $dashboard->stores();
        $selectedStore = $stores->firstWhere('id', $request->integer('store')) ?? $stores->first();

        return view('home', [
            'kpis' => $dashboard->kpis(),
            'lowStocks' => $dashboard->lowStocks(),
            'stores' => $stores,
            'selectedStore' => $selectedStore,
            'storeStocks' => $dashboard->storeStocks($selectedStore),
            'endpoints' => $this->endpoints(),
            // Compte utilisé dans l'exemple de connexion de la section « Démarrer ».
            'demoAccount' => ['email' => 'awa.dossou@demo.test', 'password' => DemoDataSeeder::DEMO_PASSWORD],
        ]);
    }

    /**
     * Référence des endpoints, regroupés par domaine.
     *
     * @return array<string, list<array{string, string, string}>> [méthode, route, description]
     */
    private function endpoints(): array
    {
        return [
            'Authentification' => [
                ['POST', '/api/auth/login', 'Connexion : e-mail et mot de passe, renvoie un jeton (seule route publique)'],
                ['GET', '/api/auth/me', 'Vendeur associé au jeton'],
                ['POST', '/api/auth/logout', 'Révoque le jeton utilisé'],
            ],
            'Magasins' => [
                ['GET', '/api/stores', 'Liste paginée · filtre search'],
                ['POST', '/api/stores', 'Créer un magasin'],
                ['GET', '/api/stores/{store}', "Détail d'un magasin"],
                ['PUT|PATCH', '/api/stores/{store}', 'Modifier un magasin'],
            ],
            'Vendeurs' => [
                ['GET', '/api/sellers', 'Liste paginée · filtres search, store_id, is_active'],
                ['POST', '/api/sellers', 'Créer un vendeur (avec mot de passe)'],
                ['GET', '/api/sellers/{seller}', "Détail d'un vendeur"],
                ['PUT|PATCH', '/api/sellers/{seller}', 'Modifier ou désactiver un vendeur'],
            ],
            'Articles' => [
                ['GET', '/api/articles', 'Liste paginée · filtres search, min_price, max_price'],
                ['POST', '/api/articles', 'Créer un article (prix en centimes)'],
                ['GET', '/api/articles/{article}', "Détail d'un article"],
                ['PUT|PATCH', '/api/articles/{article}', 'Modifier un article'],
            ],
            'Stock' => [
                ['GET', '/api/stores/{store}/stocks', "Stock d'un magasin · filtres search, low_stock"],
                ['PUT', '/api/stores/{store}/articles/{article}/low-stock-threshold', "Fixer le seuil d'alerte"],
                ['GET', '/api/stores/{store}/articles/{article}/movements', 'Historique · filtres type, operation_type, from, to, order'],
                ['GET', '/api/stocks/low', 'Stocks sous leur seuil · filtres store_id, article_id'],
            ],
            'Opérations' => [
                ['POST', '/api/stock-operations/supply', 'Approvisionner son magasin'],
                ['POST', '/api/stock-operations/sale', 'Enregistrer une vente dans son magasin'],
                ['POST', '/api/stock-operations/transfer', 'Transférer depuis son magasin vers un autre'],
                ['GET', '/api/stock-operations/{operation}', "Détail d'une opération et de ses mouvements"],
            ],
        ];
    }
}
