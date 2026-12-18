<?php

declare(strict_types=1);

namespace SocialBulletin\Core\Application\Movement\Command;

use SocialBulletin\Core\Domain\Helper\Trace;
use SocialBulletin\Core\Domain\Movement\InvalidMovement;
use SocialBulletin\Core\Domain\Movement\MovementNotDraft;
use SocialBulletin\Core\Domain\Movement\MovementNotFound;
use SocialBulletin\Core\Domain\Movement\MovementRepository;
use SocialBulletin\Core\Domain\User\UserId;

final readonly class SubmitMovementHandler
{
    public function __construct(
        private MovementRepository $movements,
    ) {
    }

    /**
     * @throws MovementNotFound when unknown or owned by another user
     * @throws MovementNotDraft when the movement already left `draft`
     * @throws InvalidMovement  when the description is still empty
     */
    #[Trace('[impl->req~submit-proposes-described-draft~1]')]
    public function __invoke(SubmitMovementCommand $command): void
    {
        $movement = $this->movements->authorMovement($command->id, UserId::from($command->authorId));
        $movement->submit();

        $this->movements->save($movement);
    }
}
