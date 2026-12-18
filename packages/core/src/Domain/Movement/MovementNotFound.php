<?php

declare(strict_types=1);

namespace SocialBulletin\Core\Domain\Movement;

use SocialBulletin\Core\Domain\Helper\DomainError;
use SocialBulletin\Core\Domain\Helper\Trace;

final class MovementNotFound extends \DomainException implements DomainError
{
    #[Trace('[impl->req~submit-hides-other-users-movement~1]')]
    public const int STATUS_CODE = 404;
}
