<?php

declare(strict_types=1);

namespace App\Tests\Support;

use Psr\Log\AbstractLogger;
use Psr\Log\LoggerInterface;

final class RecordingLogger extends AbstractLogger
{
    /**
     * @var list<array{level: mixed, message: string, context: array<mixed>}>
     */
    private array $records = [];

    public function __construct(
        private readonly LoggerInterface $inner,
    ) {
    }

    /**
     * @param array<mixed> $context
     */
    public function log($level, string|\Stringable $message, array $context = []): void
    {
        $this->records[] = [
            'level' => $level,
            'message' => (string) $message,
            'context' => $context,
        ];
        $this->inner->log($level, $message, $context);
    }

    /**
     * @return list<array{level: mixed, message: string, context: array<mixed>}>
     */
    public function records(): array
    {
        return $this->records;
    }
}
