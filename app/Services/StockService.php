<?php

namespace App\Services;

use App\Data\SellStockData;
use App\Data\SupplyStockData;
use App\Data\TransferStockData;
use App\Enums\StockMovementType;
use App\Enums\StockOperationType;
use App\Exceptions\Domain\InsufficientStockException;
use App\Exceptions\Domain\SameStoreTransferException;
use App\Exceptions\Domain\SellerNotAllowedException;
use App\Models\Seller;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Models\StockOperation;
use Closure;
use Illuminate\Database\DetectsConcurrencyErrors;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use PDOException;

/**
 * Point d'entrée unique de toute modification du stock.
 *
 * Garanties apportées par ce service :
 *
 * 1. Atomicité : chaque opération s'exécute dans une transaction. Si une étape échoue
 *    (stock insuffisant, erreur SQL…), rien n'est écrit : ni stock, ni historique.
 *
 * 2. Pas de stock négatif, même en concurrence : une sortie est faite par une mise à jour
 *    conditionnelle unique (« quantity = quantity - n WHERE quantity >= n »). La base
 *    vérifie et décrémente en une seule instruction, il n'y a donc pas de fenêtre entre
 *    la lecture et l'écriture où une autre requête pourrait s'intercaler.
 *
 * 3. Historique exact : la quantité « stock_after » est relue après la mise à jour, dans
 *    la même transaction, alors que le verrou d'écriture est détenu (transaction
 *    IMMEDIATE sous SQLite, verrou de ligne sous MySQL / PostgreSQL). Aucune autre
 *    opération ne peut modifier cette ligne entre-temps.
 *
 * 4. Base occupée : si le verrou d'écriture n'est pas obtenu à temps, l'opération est
 *    rejouée quelques fois. Au-delà, l'erreur remonte et l'API répond 503 DATABASE_BUSY.
 */
final class StockService
{
    use DetectsConcurrencyErrors;

    /**
     * Nombre de tentatives en cas d'erreur de concurrence (interblocage, base occupée).
     * Laravel ne rejoue la transaction que pour ces erreurs, jamais pour une règle métier.
     */
    private const int TRANSACTION_ATTEMPTS = 3;

    /**
     * Nombre d'essais quand la base reste verrouillée au-delà de busy_timeout dès l'ouverture
     * de la transaction. Laravel ne rejoue pas ce cas lui-même : il survient avant le premier
     * essai de DB::transaction().
     */
    private const int BUSY_ATTEMPTS = 3;

    /**
     * Approvisionne un magasin en un article.
     *
     * @throws SellerNotAllowedException si un vendeur est indiqué et n'est pas autorisé sur ce magasin.
     */
    public function supply(SupplyStockData $data): StockOperation
    {
        return $this->runOperation(function () use ($data): StockOperation {
            $seller = $this->authorizeSeller($data->sellerId, $data->storeId);

            $operation = $this->openOperation(StockOperationType::SUPPLY, $seller, $data->reason);
            $this->moveIn($operation, $data->storeId, $data->articleId, $data->quantity);

            return $operation;
        });
    }

    /**
     * Enregistre la vente d'un article par un vendeur du magasin.
     *
     * @throws SellerNotAllowedException si le vendeur n'est pas actif dans ce magasin.
     * @throws InsufficientStockException si le stock est insuffisant.
     */
    public function sell(SellStockData $data): StockOperation
    {
        return $this->runOperation(function () use ($data): StockOperation {
            $seller = $this->authorizeSeller($data->sellerId, $data->storeId);

            $operation = $this->openOperation(StockOperationType::SALE, $seller, $data->reason);
            $this->moveOut($operation, $data->storeId, $data->articleId, $data->quantity);

            return $operation;
        });
    }

    /**
     * Transfère une quantité d'un article d'un magasin à un autre.
     *
     * La sortie du magasin source est faite en premier : si elle échoue, la transaction
     * est annulée et aucun des deux stocks ne change.
     *
     * @throws SameStoreTransferException si la source et la destination sont identiques.
     * @throws SellerNotAllowedException si un vendeur est indiqué et n'est pas autorisé sur le magasin source.
     * @throws InsufficientStockException si le stock du magasin source est insuffisant.
     */
    public function transfer(TransferStockData $data): StockOperation
    {
        if ($data->sourceStoreId === $data->destinationStoreId) {
            throw new SameStoreTransferException($data->sourceStoreId);
        }

        return $this->runOperation(function () use ($data): StockOperation {
            $seller = $this->authorizeSeller($data->sellerId, $data->sourceStoreId);

            $operation = $this->openOperation(StockOperationType::TRANSFER, $seller, $data->reason);
            $this->moveOut($operation, $data->sourceStoreId, $data->articleId, $data->quantity);
            $this->moveIn($operation, $data->destinationStoreId, $data->articleId, $data->quantity);

            return $operation;
        });
    }

    /**
     * Exécute une opération dans une transaction et renvoie l'opération
     * avec ses relations chargées, prête à être sérialisée.
     *
     * @param  Closure(): StockOperation  $callback
     */
    private function runOperation(Closure $callback): StockOperation
    {
        for ($attempt = 1; ; $attempt++) {
            try {
                /** @var StockOperation $operation */
                $operation = DB::transaction($callback, self::TRANSACTION_ATTEMPTS);

                return $operation->load(['seller', 'movements']);
            } catch (QueryException|PDOException $e) {
                // Un échec à l'ouverture (BEGIN) remonte en PDOException brute, pas en QueryException.
                // Rejouer est sans risque : la transaction n'a pas démarré ou a été annulée,
                // donc rien n'a été écrit. Une règle métier refusée n'arrive jamais ici.
                if ($attempt >= self::BUSY_ATTEMPTS || ! $this->causedByConcurrencyError($e)) {
                    throw $e;
                }

                // Attente courte et aléatoire, pour que les requêtes en attente ne se
                // réveillent pas toutes au même instant.
                usleep(random_int(50_000, 200_000));
            }
        }
    }

    /**
     * Vérifie que le vendeur indiqué peut agir sur le stock du magasin.
     *
     * La vérification a lieu dans la transaction, pour tenir compte de l'état
     * du vendeur au moment exact de l'opération.
     *
     * @throws SellerNotAllowedException
     */
    private function authorizeSeller(?int $sellerId, int $storeId): ?Seller
    {
        if ($sellerId === null) {
            return null;
        }

        $seller = Seller::query()->findOrFail($sellerId);

        if (! $seller->canOperateOn($storeId)) {
            throw SellerNotAllowedException::for($seller, $storeId);
        }

        return $seller;
    }

    /**
     * Crée l'en-tête de l'opération, auquel les mouvements seront rattachés.
     */
    private function openOperation(StockOperationType $type, ?Seller $seller, ?string $reason): StockOperation
    {
        return StockOperation::query()->create([
            'type' => $type,
            'seller_id' => $seller?->id,
            'reason' => $reason,
        ]);
    }

    /**
     * Définit le seuil d'alerte de stock bas d'un article dans un magasin.
     *
     * Le seuil peut être fixé avant le premier approvisionnement : la ligne de stock
     * est alors créée avec une quantité nulle. Cette méthode ne touche jamais à la
     * quantité, elle ne produit donc aucun mouvement.
     */
    public function setLowStockThreshold(int $storeId, int $articleId, int $threshold): Stock
    {
        return DB::transaction(function () use ($storeId, $articleId, $threshold): Stock {
            $this->ensureStockRow($storeId, $articleId);

            $stock = Stock::query()->forStoreArticle($storeId, $articleId)->firstOrFail();
            $stock->update(['low_stock_threshold' => $threshold]);

            return $stock->load('article');
        }, self::TRANSACTION_ATTEMPTS);
    }

    /**
     * Crée la ligne de stock d'un article dans un magasin si elle n'existe pas encore.
     *
     * insertOrIgnore reste sûr si deux requêtes la créent en même temps :
     * la contrainte d'unicité (store_id, article_id) n'en garde qu'une.
     */
    private function ensureStockRow(int $storeId, int $articleId): void
    {
        $now = now();

        Stock::query()->insertOrIgnore([
            'store_id' => $storeId,
            'article_id' => $articleId,
            'quantity' => 0,
            'low_stock_threshold' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    /**
     * Ajoute une quantité au stock d'un article dans un magasin.
     *
     * La ligne de stock est créée à la volée lors du premier approvisionnement.
     */
    private function moveIn(StockOperation $operation, int $storeId, int $articleId, int $quantity): StockMovement
    {
        $this->ensureStockRow($storeId, $articleId);

        Stock::query()
            ->forStoreArticle($storeId, $articleId)
            ->increment('quantity', $quantity);

        return $this->recordMovement($operation, $storeId, $articleId, StockMovementType::IN, $quantity);
    }

    /**
     * Retire une quantité du stock d'un article dans un magasin.
     *
     * La condition « quantity >= n » et la décrémentation forment une seule instruction
     * SQL : si aucune ligne n'est modifiée, le stock était insuffisant (ou inexistant).
     *
     * @throws InsufficientStockException
     */
    private function moveOut(StockOperation $operation, int $storeId, int $articleId, int $quantity): StockMovement
    {
        $updatedRows = Stock::query()
            ->forStoreArticle($storeId, $articleId)
            ->where('quantity', '>=', $quantity)
            ->decrement('quantity', $quantity);

        if ($updatedRows === 0) {
            throw new InsufficientStockException(
                storeId: $storeId,
                articleId: $articleId,
                requested: $quantity,
                available: $this->currentQuantity($storeId, $articleId),
            );
        }

        return $this->recordMovement($operation, $storeId, $articleId, StockMovementType::OUT, $quantity);
    }

    /**
     * Enregistre le mouvement avec la quantité en stock relue juste après la mise à jour.
     */
    private function recordMovement(
        StockOperation $operation,
        int $storeId,
        int $articleId,
        StockMovementType $type,
        int $quantity,
    ): StockMovement {
        return StockMovement::query()->create([
            'operation_id' => $operation->id,
            'store_id' => $storeId,
            'article_id' => $articleId,
            'type' => $type,
            'quantity' => $quantity,
            'stock_after' => $this->currentQuantity($storeId, $articleId),
        ]);
    }

    /**
     * Quantité actuellement en stock ; 0 si l'article n'a jamais été approvisionné.
     */
    private function currentQuantity(int $storeId, int $articleId): int
    {
        return (int) Stock::query()
            ->forStoreArticle($storeId, $articleId)
            ->value('quantity');
    }
}
