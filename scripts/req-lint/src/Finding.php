<?php

declare(strict_types=1);

namespace SocialBulletin\Scripts\ReqLint;

final readonly class Finding
{
    public const ERROR = 'error';

    public const WARNING = 'warning';

    public function __construct(
        public string $file,
        public int $line,
        public string $requirementId,
        public string $severity,
        public string $rule,
        public string $message,
    ) {
    }

    public function __toString(): string
    {
        return sprintf(
            '%s:%d: %s [%s] %s: %s',
            $this->file,
            $this->line,
            $this->severity,
            $this->rule,
            $this->requirementId,
            $this->message,
        );
    }
}
