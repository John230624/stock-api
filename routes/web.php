<?php

use App\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Route;

// Page d'accueil : présentation de l'API et tableau de bord en direct.
Route::get('/', HomeController::class)->name('home');
