<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Process\Pool;
use Illuminate\Support\Facades\Process;
use RuntimeException;

/**
 * Vérifie le comportement du stock sous accès réellement simultanés.
 *
 * Les tests PHPUnit s'exécutent dans un seul processus et ne peuvent pas reproduire
 * une vraie concurrence. Cette commande lance N processus PHP en parallèle, qui
 * vendent chacun une unité du même article sur une base SQLite dédiée, puis vérifie :
 *
 * - qu'aucune erreur technique ne survient ;
 * - que les ventes acceptées sont exactement min(tentatives abouties, stock) ;
 * - que le stock final n'est jamais négatif et correspond aux ventes acceptées ;
 * - que l'historique est exact : un mouvement par vente, et des « stock_after »
 *   qui se suivent sans trou ni doublon.
 *
 * Sous très forte charge, une vente peut être refusée parce que la base est restée
 * occupée (l'API répond alors 503 DATABASE_BUSY). Ce refus est sans risque, rien n'est
 * écrit : il est compté à part et ne fausse aucune vérification.
 *
 * La base de vérification est séparée : la base de travail n'est pas modifiée.
 */
class ConcurrencyCheckCommand extends Command
{
    protected $signature = 'stock:concurrency-check
        {--workers=25 : Nombre de ventes lancées en parallèle}
        {--stock=10 : Stock initial de l\'article}';

    protected $description = 'Lance des ventes simultanées et vérifie que le stock et l\'historique restent cohérents';

    public function handle(): int
    {
        $workers = max(1, (int) $this->option('workers'));
        $initialStock = max(1, (int) $this->option('stock'));

        $database = storage_path('app/concurrency-check.sqlite');
        $env = ['DB_CONNECTION' => 'sqlite', 'DB_DATABASE' => $database];

        $this->components->info("{$workers} ventes simultanées d'une unité, sur un stock initial de {$initialStock}.");

        $this->prepareDatabase($database, $env, $initialStock);
        $outcomes = $this->runConcurrentSales($workers, $env);
        $report = $this->readReport($env);

        return $this->verify($outcomes, $report, $workers, $initialStock) ? self::SUCCESS : self::FAILURE;
    }

    /**
     * Crée une base SQLite neuve et y place le stock initial.
     *
     * @param  array<string, string>  $env
     */
    private function prepareDatabase(string $database, array $env, int $initialStock): void
    {
        foreach ([$database, "{$database}-wal", "{$database}-shm"] as $file) {
            if (is_file($file)) {
                unlink($file);
            }
        }
        touch($database);

        $this->artisan($env, ['migrate', '--force']);
        $this->artisan($env, ['stock:concurrency-worker', 'setup', "--stock={$initialStock}"]);
    }

    /**
     * Lance toutes les ventes en même temps et collecte le résultat de chacune.
     *
     * @param  array<string, string>  $env
     * @return array<string, int> Nombre de résultats par type (OK, REFUSED, BUSY, ERROR).
     */
    private function runConcurrentSales(int $workers, array $env): array
    {
        $results = Process::pool(function (Pool $pool) use ($workers, $env): void {
            for ($i = 1; $i <= $workers; $i++) {
                $pool->as("vente-{$i}")
                    ->path(base_path())
                    // Large marge : sur une machine chargée, démarrer N processus PHP prend du temps.
                    ->timeout(300)
                    ->env($env)
                    ->command([PHP_BINARY, 'artisan', 'stock:concurrency-worker', 'sell']);
            }
        })->start()->wait();

        $outcomes = ['OK' => 0, 'REFUSED' => 0, 'BUSY' => 0, 'ERROR' => 0];

        foreach ($results as $name => $result) {
            $outcome = trim($result->output());

            if ($result->successful() && isset($outcomes[$outcome]) && $outcome !== 'ERROR') {
                $outcomes[$outcome]++;
            } else {
                $outcomes['ERROR']++;
                $this->components->error("{$name} : ".trim($outcome."\n".$result->errorOutput()));
            }
        }

        return $outcomes;
    }

    /**
     * @param  array<string, string>  $env
     * @return array{quantity: int, out_movements: int, stock_after: list<int>}
     */
    private function readReport(array $env): array
    {
        return json_decode($this->artisan($env, ['stock:concurrency-worker', 'report']), true, flags: JSON_THROW_ON_ERROR);
    }

    /**
     * Compare le résultat observé au résultat attendu et affiche le bilan.
     *
     * @param  array<string, int>  $outcomes
     * @param  array{quantity: int, out_movements: int, stock_after: list<int>}  $report
     */
    private function verify(array $outcomes, array $report, int $workers, int $initialStock): bool
    {
        // Une vente refusée pour base occupée n'a rien écrit : elle ne compte pas comme tentative aboutie.
        $completedAttempts = $workers - $outcomes['BUSY'];
        $expectedSales = min($completedAttempts, $initialStock);
        // Chaque vente acceptée laisse une unité de moins : stock-1, stock-2, …
        $expectedHistory = $expectedSales > 0 ? range($initialStock - 1, $initialStock - $expectedSales) : [];

        $checks = [
            'Ventes acceptées' => [$expectedSales, $outcomes['OK']],
            'Ventes refusées (stock insuffisant)' => [$completedAttempts - $expectedSales, $outcomes['REFUSED']],
            'Erreurs techniques' => [0, $outcomes['ERROR']],
            'Stock final' => [$initialStock - $expectedSales, $report['quantity']],
            'Mouvements de sortie enregistrés' => [$expectedSales, $report['out_movements']],
            'Historique stock_after' => [implode(', ', $expectedHistory), implode(', ', $report['stock_after'])],
        ];

        $rows = [];
        $passed = true;

        foreach ($checks as $label => [$expected, $actual]) {
            $ok = $expected === $actual;
            $passed = $passed && $ok;
            $rows[] = [$label, (string) $expected, (string) $actual, $ok ? 'OK' : 'ÉCHEC'];
        }

        $this->table(['Vérification', 'Attendu', 'Obtenu', ''], $rows);

        if ($outcomes['BUSY'] > 0) {
            $this->components->warn("{$outcomes['BUSY']} vente(s) refusée(s) car la base est restée occupée (503 côté API) : rien n'a été écrit pour elles.");
        }

        $passed
            ? $this->components->info('Stock et historique cohérents sous concurrence.')
            : $this->components->error('Incohérence détectée sous concurrence.');

        return $passed;
    }

    /**
     * Exécute une commande Artisan dans un processus séparé, sur la base de vérification.
     *
     * @param  array<string, string>  $env
     * @param  list<string>  $arguments
     */
    private function artisan(array $env, array $arguments): string
    {
        $result = Process::path(base_path())
            ->env($env)
            ->run([PHP_BINARY, 'artisan', ...$arguments]);

        if ($result->failed()) {
            throw new RuntimeException('Échec de « artisan '.implode(' ', $arguments)."» : {$result->errorOutput()}{$result->output()}");
        }

        return $result->output();
    }
}
