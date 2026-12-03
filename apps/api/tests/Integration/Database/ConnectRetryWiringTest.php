<?php

declare(strict_types=1);

namespace App\Tests\Integration\Database;

use App\Database\ConnectRetryMiddleware;
use App\Tests\Integration\IntegrationTestCase;
use Doctrine\DBAL\Connection;

final class ConnectRetryWiringTest extends IntegrationTestCase
{
    public function testTheApplicationConnectionWaitsForAResumingDatabase(): void
    {
        $middlewares = self::service(Connection::class)->getConfiguration()->getMiddlewares();

        self::assertContains(
            ConnectRetryMiddleware::class,
            array_map(static fn (object $middleware): string => $middleware::class, $middlewares),
        );
    }
}
