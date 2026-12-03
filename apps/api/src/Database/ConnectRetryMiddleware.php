<?php

declare(strict_types=1);

namespace App\Database;

use Doctrine\DBAL\Driver;
use Doctrine\DBAL\Driver\Middleware;
use Psr\Log\LoggerInterface;

/**
 * The budget stays under the API Lambda's 28 second timeout (ADR-0016), so a cluster that is
 * still resuming ends in a database error instead of a killed function.
 */
final readonly class ConnectRetryMiddleware implements Middleware
{
    private const BUDGET_SECONDS = 24;

    public function __construct(
        private LoggerInterface $logger,
    ) {
    }

    public function wrap(Driver $driver): Driver
    {
        return new ConnectRetryDriver(
            $driver,
            self::BUDGET_SECONDS,
            static fn (): float => hrtime(true) / 1e9,
            static function (float $seconds): void {
                usleep((int) round($seconds * 1_000_000));
            },
            $this->logger,
        );
    }
}
