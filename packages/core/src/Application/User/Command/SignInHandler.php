<?php

declare(strict_types=1);

namespace SocialBulletin\Core\Application\User\Command;

use SocialBulletin\Core\Domain\Helper\Trace;
use SocialBulletin\Core\Domain\User\InvalidEmailAddress;
use SocialBulletin\Core\Domain\User\User;
use SocialBulletin\Core\Domain\User\UserId;
use SocialBulletin\Core\Domain\User\UserRepository;

final readonly class SignInHandler
{
    public function __construct(
        private UserRepository $users,
    ) {
    }

    /**
     * @throws InvalidEmailAddress when the email is empty or malformed
     */
    #[Trace('[impl->req~sign-in-registers-new-email~1]')]
    #[Trace('[impl->req~sign-in-reuses-known-email~1]')]
    public function __invoke(SignInCommand $command): void
    {
        $email = User::normaliseEmail($command->email);

        if (null !== $this->users->findByEmail($email)) {
            return;
        }

        $this->users->save(User::register(UserId::generate(), $email));
    }
}
