<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Journal des opérations métier sur le stock (approvisionnement, vente, transfert).
 *
 * Une opération répond aux questions « quoi », « par qui » et « quand » ;
 * ses mouvements (stock_movements) répondent à « où » et « combien ».
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_operations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            // restrictOnDelete : l'historique ne doit jamais perdre l'auteur d'une opération.
            $table->foreignId('seller_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('reason')->nullable();
            // Ajout au schéma imposé : created_at est le « quand » exigé par la traçabilité.
            $table->timestamps();

            $table->index(['type', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_operations');
    }
};
