<?php

namespace App\Console\Commands;

use App\Data\SellStockData;
use App\Data\SupplyStockData;
use App\Enums\StockMovementType;
use App\Exceptions\Domain\InsufficientStockException;
use App\Models\Article;
use App\Models\Seller;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Models\Store;
use App\Services\StockService;
use Illuminate\Console\Command;
use Illuminate\Database\DetectsConcurrencyErrors;
use Illuminate\Database\QueryException;
use PDOException;

/**
 * Processus de travail de « stock:concurrency-check ». Usage interne, masqué de la liste.
 *
 * Il s'exécute sur la base de vérification, dont les identifiants sont connus :
 * magasin 1, article 1 et vendeur 1 sont créés par l'action « setup ».
 */
class ConcurrencyWorkerCommand extends Command
{
    use DetectsConcurrencyErrors;

    protected $signature = 'stock:concurrency-worker
        {action : setup, sell ou report}
        {--stock=10 : Stock initial (action setup)}';

    protected $description = 'Processus de travail de stock:concurrency-check (usage interne)';

    protected $hidden = true;

    public function handle(StockService $stock): int
    {
        return match ($this->argument('action')) {
            'setup' => $this->setup($stock),
            'sell' => $this->sell($stock),
            'report' => $this->report(),
            default => $this->invalidAction(),
        };
    }

    /**
     * Crée un magasin, un article, un vendeur, et approvisionne le stock initial.
     */
    private function setup(StockService $stock): int
    {
        $store = Store::query()->create(['code' => 'CONC-01', 'name' => 'Vérification de concurrence']);
        $article = Article::query()->create(['sku' => 'CONC-ART', 'name' => 'Article de test', 'price' => 100]);
        Seller::query()->create([
            'store_id' => $store->id,
            'first_name' => 'Test',
            'last_name' => 'Concurrence',
            'email' => 'concurrence@demo.test',
        ]);

        $stock->supply(new SupplyStockData($store->id, $article->id, (int) $this->option('stock')));

        return self::SUCCESS;
    }

    /**
     * Tente de vendre une unité et écrit le résultat sur la sortie standard :
     * OK (vendue), REFUSED (stock insuffisant) ou BUSY (base occupée, rien d'écrit).
     */
    private function sell(StockService $stock): int
    {
        try {
            $stock->sell(new SellStockData(storeId: 1, articleId: 1, quantity: 1, sellerId: 1));
            $this->output->write('OK');
        } catch (InsufficientStockException) {
            $this->output->write('REFUSED');
        } catch (QueryException|PDOException $e) {
            // Même cas que la réponse 503 DATABASE_BUSY de l'API ; toute autre erreur SQL remonte.
            if (! $this->causedByConcurrencyError($e)) {
                throw $e;
            }
            $this->output->write('BUSY');
        }

        return self::SUCCESS;
    }

    /**
     * Écrit l'état final du stock et de l'historique, au format JSON.
     */
    private function report(): int
    {
        $this->output->write(json_encode([
            'quantity' => (int) Stock::query()->forStoreArticle(1, 1)->value('quantity'),
            'out_movements' => StockMovement::query()->where('type', StockMovementType::OUT)->count(),
            'stock_after' => StockMovement::query()
                ->where('type', StockMovementType::OUT)
                ->orderBy('id')
                ->pluck('stock_after')
                ->map(fn ($value) => (int) $value)
                ->all(),
        ], JSON_THROW_ON_ERROR));

        return self::SUCCESS;
    }

    private function invalidAction(): int
    {
        $this->components->error('Action inconnue : utilisez setup, sell ou report.');

        return self::INVALID;
    }
}
