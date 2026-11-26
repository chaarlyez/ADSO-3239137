<?php

declare(strict_types=1);

namespace App\Infrastructure\Http\Support;

use App\Application\Exception\ConflictException;
use App\Application\Exception\ForbiddenException;
use App\Application\Exception\NotFoundException;
use App\Application\Exception\UnauthorizedException;
use App\Application\Exception\ValidationException as AppValidationException;
use App\Domain\Shared\DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException as LaravelValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Traduce **cualquier** excepción al cuerpo de error único del contrato (§2, RNF-4):
 * `{ "error": { "code", "message", "details"? } }`. `code` es estable y en inglés; `message` va en
 * español. Ninguna respuesta incluye `password` (Art. IX, RNF-3): por eso el 500 genérico no filtra
 * el mensaje interno. Es el único sitio que decide el código HTTP a partir del tipo de excepción.
 */
final class ErrorResponder
{
    public static function render(\Throwable $e): JsonResponse
    {
        return match (true) {
            $e instanceof UnauthorizedException => self::body(401, 'unauthorized', $e->getMessage()),
            $e instanceof ForbiddenException => self::body(403, 'forbidden', $e->getMessage()),
            $e instanceof NotFoundException => self::body(404, 'not_found', $e->getMessage()),
            $e instanceof ConflictException => self::body(409, 'conflict', $e->getMessage()),
            $e instanceof AppValidationException => self::body(422, 'unprocessable_entity', $e->getMessage()),
            $e instanceof DomainException => self::body(422, 'unprocessable_entity', $e->getMessage()),
            $e instanceof LaravelValidationException => self::body(
                422,
                'unprocessable_entity',
                'Los datos enviados no son válidos.',
                ['fields' => $e->errors()],
            ),
            $e instanceof NotFoundHttpException => self::body(404, 'not_found', 'El recurso solicitado no existe.'),
            $e instanceof HttpExceptionInterface => self::body(
                $e->getStatusCode(),
                'bad_request',
                $e->getMessage() !== '' ? $e->getMessage() : 'Solicitud no válida.',
            ),
            default => self::body(500, 'internal_error', 'Ocurrió un error inesperado.'),
        };
    }

    /** @param array<string, mixed>|null $details */
    private static function body(int $status, string $code, string $message, ?array $details = null): JsonResponse
    {
        $error = ['code' => $code, 'message' => $message];
        if ($details !== null) {
            $error['details'] = $details;
        }

        return new JsonResponse(['error' => $error], $status);
    }
}
