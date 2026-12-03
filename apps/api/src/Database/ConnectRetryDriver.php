<?php

declare(strict_types=1);

namespace App\Database;

use Doctrine\DBAL\Driver;
use Doctrine\DBAL\Driver\Connection;
use Doctrine\DBAL\Driver\Exception as DriverException;
use Doctrine\DBAL\Driver\Middleware\AbstractDriverMiddleware;
use Psr\Log\LoggerInterface;

/**
 * Waits for the database instead of failing the request: an Aurora cluster that scaled to zero
 * refuses connections for about twenty seconds while it resumes (ADR-0016).
 */
final class ConnectRetryDriver extends AbstractDriverMiddleware
{
    private const LONGEST_ATTEMPT_SECONDS = 5;

    private const FIRST_NAP_SECONDS = 0.5;

    private const LONGEST_NAP_SECONDS = 3.0;

    /**
     * @param \Closure(): float $clock seconds, only ever compared with itself
     * @param \Closure(float): void $sleep
     */
    public function __construct(
        Driver $driver,
        private readonly int $budgetSeconds,
        private readonly \Closure $clock,
        private readonly \Closure $sleep,
        private readonly ?LoggerInterface $logger = null,
    ) {
        parent::__construct($driver);
    }

    public function connect(array $params): Connection
    {
        $deadline = ($this->clock)() + $this->budgetSeconds;
        $nap = self::FIRST_NAP_SECONDS;

        while (true) {
            $remaining = $deadline - ($this->clock)();
            $params['driverOptions'][\PDO::ATTR_TIMEOUT] = min(self::LONGEST_ATTEMPT_SECONDS, max(1, (int) ceil($remaining)));

            try {
                return parent::connect($params);
            } catch (DriverException $exception) {
                if (! self::isWorthWaitingFor($exception) || ($this->clock)() + $nap >= $deadline) {
                    throw $exception;
                }

                $this->logger?->warning('The database is not accepting connections yet; trying again.', [
                    'sqlState' => $exception->getSQLState(),
                    'nap' => $nap,
                ]);
                ($this->sleep)($nap);
                $nap = min(self::LONGEST_NAP_SECONDS, $nap * 2);
            }
        }
    }

    /**
     * A connection that failed or timed out (class 08), or a server that is still starting up.
     */
    private static function isWorthWaitingFor(DriverException $exception): bool
    {
        $sqlState = $exception->getSQLState() ?? '';

        return str_starts_with($sqlState, '08') || '57P03' === $sqlState;
    }
}
