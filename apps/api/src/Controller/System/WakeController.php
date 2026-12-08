<?php

declare(strict_types=1);

namespace App\Controller\System;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception as DbalException;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Wakes the database: the connection waits out a paused Aurora cluster resuming (ADR-0016).
 */
final readonly class WakeController
{
    public function __construct(
        private Connection $connection,
    ) {
    }

    #[Route('/api/wake', name: 'api_wake', methods: ['GET'])]
    public function __invoke(): JsonResponse
    {
        try {
            $this->connection->executeQuery('SELECT 1');
        } catch (DbalException) {
            return new JsonResponse([
                'status' => 'unavailable',
            ], Response::HTTP_SERVICE_UNAVAILABLE);
        }

        return new JsonResponse([
            'status' => 'ok',
        ]);
    }
}
