<?php

declare(strict_types=1);

namespace App\Tests\Integration\Database;

use App\Database\ConnectRetryDriver;
use Doctrine\DBAL\Driver;
use Doctrine\DBAL\Driver\Connection;
use Doctrine\DBAL\Driver\Exception as DriverException;
use PHPUnit\Framework\TestCase;

/**
 * An Aurora cluster that scaled to zero refuses connections for about twenty seconds while it resumes.
 */
final class ConnectRetryDriverTest extends TestCase
{
    private const BUDGET_SECONDS = 24;

    private float $now = 0.0;

    /**
     * @var list<float>
     */
    private array $naps = [];

    public function testItKeepsTryingUntilTheClusterAnswers(): void
    {
        $connection = $this->createStub(Connection::class);
        $attempts = 0;
        $driver = $this->driver(function () use (&$attempts, $connection): Connection {
            if (++$attempts < 4) {
                throw $this->failure('08006');
            }

            return $connection;
        });

        self::assertSame($connection, $driver->connect([]));
        self::assertSame(4, $attempts);
        self::assertCount(3, $this->naps);
    }

    public function testItAlsoRetriesWhileTheServerIsStartingUp(): void
    {
        $connection = $this->createStub(Connection::class);
        $attempts = 0;
        $driver = $this->driver(function () use (&$attempts, $connection): Connection {
            if (1 === ++$attempts) {
                throw $this->failure('57P03');
            }

            return $connection;
        });

        self::assertSame($connection, $driver->connect([]));
    }

    public function testItGivesUpWithTheLastFailureOnceTheBudgetIsSpent(): void
    {
        $attempts = 0;
        $driver = $this->driver(function () use (&$attempts): Connection {
            $this->now += 1.0;
            ++$attempts;

            throw $this->failure('08006', 'attempt '.$attempts);
        });

        try {
            $driver->connect([]);
            self::fail('The connection should have been given up on.');
        } catch (DriverException $exception) {
            self::assertSame('attempt '.$attempts, $exception->getMessage());
        }

        self::assertGreaterThan(3, $attempts);
        self::assertLessThanOrEqual(self::BUDGET_SECONDS, $this->now);
    }

    public function testItDoesNotRetryAFailureThatWaitingCannotFix(): void
    {
        $attempts = 0;
        $driver = $this->driver(function () use (&$attempts): Connection {
            ++$attempts;

            throw $this->failure('28P01');
        });

        $this->expectException(DriverException::class);

        try {
            $driver->connect([]);
        } finally {
            self::assertSame(1, $attempts);
            self::assertSame([], $this->naps);
        }
    }

    public function testEachAttemptIsBoundedByWhatIsLeftOfTheBudget(): void
    {
        $timeouts = [];
        $driver = $this->driver(function (array $params) use (&$timeouts): Connection {
            $timeouts[] = $params['driverOptions'][\PDO::ATTR_TIMEOUT];
            $this->now += 10.0;

            throw $this->failure('08006');
        });

        try {
            $driver->connect([]);
        } catch (DriverException) {
        }

        self::assertSame([5, 5, 3], $timeouts);
    }

    /**
     * @param callable(array<string, mixed>): Connection $connect
     */
    private function driver(callable $connect): ConnectRetryDriver
    {
        $wrapped = $this->createStub(Driver::class);
        $wrapped->method('connect')->willReturnCallback($connect);

        return new ConnectRetryDriver(
            $wrapped,
            self::BUDGET_SECONDS,
            fn (): float => $this->now,
            function (float $seconds): void {
                $this->naps[] = $seconds;
                $this->now += $seconds;
            },
        );
    }

    private function failure(string $sqlState, string $message = 'connection failed'): DriverException
    {
        return new class($message, $sqlState) extends \Exception implements DriverException {
            public function __construct(
                string $message,
                private readonly string $sqlState
            ) {
                parent::__construct($message);
            }

            public function getSQLState(): string
            {
                return $this->sqlState;
            }
        };
    }
}
