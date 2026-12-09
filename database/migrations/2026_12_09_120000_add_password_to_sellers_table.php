<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Mot de passe des vendeurs, pour l'authentification par jeton.
 *
 * Nullable : un vendeur sans mot de passe existe toujours dans le référentiel et dans
 * l'historique, mais ne peut pas se connecter. Cela permet aussi d'ajouter la colonne
 * à une base déjà remplie.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sellers', function (Blueprint $table) {
            $table->string('password')->nullable()->after('email');
        });
    }

    public function down(): void
    {
        Schema::table('sellers', function (Blueprint $table) {
            $table->dropColumn('password');
        });
    }
};
