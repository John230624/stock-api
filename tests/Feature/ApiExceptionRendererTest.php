<?php

namespace Tests\Feature;

use App\Exceptions\ApiExceptionRenderer;
use Illuminate\Database\QueryException;
use PDOException;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;
use Tests\TestCase;

/**
 * Cas d'erreur difficiles à provoquer par une requête HTTP : base occupée, erreur inattendue.
 */
class ApiExceptionRendererTest extends TestCase
{
    #[Test]
    public function une_base_verrouillee_donne_une_erreur_503_que_le_client_peut_rejouer(): void
    {
        $renderer = app(ApiExceptionRenderer::class);

        // À l'ouverture de la transaction, SQLite remonte une PDOException brute ;
        // pendant une requête, Laravel l'enveloppe dans une QueryException.
        $atBegin = new PDOException('SQLSTATE[HY000]: General error: 5 database is locked');
        $duringQuery = new QueryException('sqlite', 'update stocks set quantity = ?', [1], $atBegin);

        foreach ([$atBegin, $duringQuery] as $exception) {
            $response = $renderer->render($exception);

            $this->assertSame(503, $response->getStatusCode());
            $this->assertSame('DATABASE_BUSY', $response->getData(true)['error']['code']);
            $this->assertSame('1', $response->headers->get('Retry-After'));
        }
    }

    #[Test]
    public function une_erreur_inattendue_ne_revele_rien_hors_mode_debug(): void
    {
        config(['app.debug' => false]);

        $response = app(ApiExceptionRenderer::class)->render(new RuntimeException('secret interne'));

        $this->assertSame(500, $response->getStatusCode());
        $this->assertSame('INTERNAL_ERROR', $response->getData(true)['error']['code']);
        $this->assertStringNotContainsString('secret interne', $response->getContent());
    }
}
