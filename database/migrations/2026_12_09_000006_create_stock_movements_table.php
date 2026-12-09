<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Mouvements unitaires de stock, rattachés à une opération.
 *
 * Les lignes sont immuables : on n'en modifie ni n'en supprime jamais.
 * Une correction passe par une nouvelle opération.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('operation_id')->constrained('stock_operations')->restrictOnDelete();
            $table->foreignId('store_id')->constrained()->restrictOnDelete();
            $table->foreignId('article_id')->constrained()->restrictOnDelete();
            $table->string('type');
            // Toujours strictement positive : le sens est porté par la colonne type.
            $table->unsignedInteger('quantity');
            // Quantité en stock juste après ce mouvement, utile pour auditer l'historique.
            $table->unsignedInteger('stock_after');
            $table->timestamps();

            // Sert l'historique d'un article dans un magasin, trié chronologiquement.
            $table->index(['store_id', 'article_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
    }
};
