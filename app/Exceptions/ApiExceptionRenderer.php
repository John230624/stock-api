<?php

namespace App\Exceptions;

use App\Exceptions\Domain\BusinessRuleException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * Transforme toute exception levée sur l'API en une réponse JSON au format unique :
 *
 *     {
 *         "error": {
 *             "code": "INSUFFICIENT_STOCK",
 *             "message": "Stock insuffisant : 10 demandé(s), 3 disponible(s).",
 *             "details": { ... }
 *         }
 *     }
 *
 * Le client peut ainsi traiter toutes les erreurs de la même façon, en se fiant au
 * champ « code » plutôt qu'au libellé. Ce renderer ne fait que la mise en forme :
 * le signalement (logs) reste assuré par le gestionnaire d'exceptions de Laravel.
 */
final class ApiExceptionRenderer
{
    public function render(Throwable $e): JsonResponse
    {
        return match (true) {
            $e instanceof BusinessRuleException => $this->respond(
                $e->httpStatus(),
                $e->errorCode(),
                $e->getMessage(),
                $e->details(),
            ),

            $e instanceof ValidationException => $this->respond(
                422,
                'VALIDATION_FAILED',
                'Les données envoyées sont invalides.',
                $e->errors(),
            ),

            $e instanceof AuthenticationException => $this->respond(
                401,
                'UNAUTHENTICATED',
                'Authentification requise.',
            ),

            // Laravel a déjà converti ModelNotFoundException en NotFoundHttpException
            // et AuthorizationException en AccessDeniedHttpException à ce stade.
            $e instanceof HttpExceptionInterface => $this->fromHttpException($e),

            default => $this->respond(
                500,
                'INTERNAL_ERROR',
                'Une erreur interne est survenue.',
                $this->debugDetails($e),
            ),
        };
    }

    /**
     * Associe un code d'erreur lisible aux statuts HTTP les plus courants.
     */
    private function fromHttpException(HttpExceptionInterface $e): JsonResponse
    {
        $status = $e->getStatusCode();

        [$code, $message] = match ($status) {
            403 => ['FORBIDDEN', 'Action non autorisée.'],
            404 => ['NOT_FOUND', 'Ressource introuvable.'],
            405 => ['METHOD_NOT_ALLOWED', 'Méthode HTTP non autorisée sur cette route.'],
            429 => ['TOO_MANY_REQUESTS', 'Trop de requêtes, réessayez plus tard.'],
            default => ['HTTP_ERROR', $e->getMessage() ?: 'Erreur HTTP.'],
        };

        return $this->respond($status, $code, $message, headers: $e->getHeaders());
    }

    /**
     * En mode debug uniquement, expose la cause technique pour faciliter le diagnostic.
     * En production, aucun détail interne ne doit fuiter vers le client.
     *
     * @return array<string, mixed>
     */
    private function debugDetails(Throwable $e): array
    {
        if (! config('app.debug')) {
            return [];
        }

        return [
            'exception' => $e::class,
            'message' => $e->getMessage(),
            'file' => $e->getFile().':'.$e->getLine(),
        ];
    }

    /**
     * @param  array<string, mixed>  $details
     * @param  array<string, string>  $headers
     */
    private function respond(
        int $status,
        string $code,
        string $message,
        array $details = [],
        array $headers = [],
    ): JsonResponse {
        return new JsonResponse([
            'error' => [
                'code' => $code,
                'message' => $message,
                // Objet JSON vide plutôt que tableau vide, pour un type de champ constant.
                'details' => (object) $details,
            ],
        ], $status, $headers);
    }
}
