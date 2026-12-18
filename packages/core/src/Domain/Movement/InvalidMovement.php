<?php

declare(strict_types=1);

namespace SocialBulletin\Core\Domain\Movement;

use SocialBulletin\Core\Domain\Helper\DomainError;
use SocialBulletin\Core\Domain\Helper\Trace;

final class InvalidMovement extends \DomainException implements DomainError
{
    #[Trace('[impl->req~submit-rejects-empty-description~1]')]
    public const int STATUS_CODE = 400;

    /**
     * @param array<string, string> $errors field name => translation key
     */
    public function __construct(
        public readonly array $errors,
        string $message,
        ?\Throwable $previous = null,
    ) {
        parent::__construct($message, 0, $previous);
    }
}
