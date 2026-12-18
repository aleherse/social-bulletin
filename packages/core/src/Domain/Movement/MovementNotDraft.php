<?php

declare(strict_types=1);

namespace SocialBulletin\Core\Domain\Movement;

use SocialBulletin\Core\Domain\Helper\DomainError;
use SocialBulletin\Core\Domain\Helper\Trace;

final class MovementNotDraft extends \DomainException implements DomainError
{
    #[Trace('[impl->req~submit-rejects-non-draft~1]')]
    public const int STATUS_CODE = 409;
}
