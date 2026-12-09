<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Quantité disponible d'un article dans un magasin.
 *
 * Cette table est l'état courant ; l'historique complet se trouve dans
 * stock_operations et stock_movements. Elle n'est jamais modifiée directement :
 * seul App\Services\StockService la met à jour, toujours avec un mouvement associé.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained()->restrictOnDelete();
            $table->foreignId('article_id')->constrained()->restrictOnDelete();

            // Attention : SQLite n'applique pas UNSIGNED. L'absence de stock négatif est
            // garantie par la mise à jour conditionnelle du StockService, pas par la base.
            $table->unsignedInteger('quantity')->default(0);

            // Seuil d'alerte de stock bas, défini par magasin et par article.
            // Il est stocké ici car stocks est déjà unique par couple (store_id, article_id).
            // Un seuil à 0 désactive l'alerte, la quantité ne pouvant pas être négative.
            $table->unsignedInteger('low_stock_threshold')->default(0);

            $table->timestamps();

            $table->unique(['store_id', 'article_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stocks');
    }
};
