<?php

declare(strict_types=1);

namespace spec\SocialBulletin\Core\Application\User\Query;

use PhpSpec\ObjectBehavior;
use SocialBulletin\Core\Application\User\Model\User;
use SocialBulletin\Core\Application\User\Provider\UserProvider;
use SocialBulletin\Core\Application\User\Query\CurrentUserQuery;
use SocialBulletin\Core\Domain\Helper\Trace;

final class CurrentUserHandlerSpec extends ObjectBehavior
{
    public function let(UserProvider $users): void
    {
        $this->beConstructedWith($users);
    }

    #[Trace('[utest->req~me-answers-signed-in-user~1]')]
    public function it_returns_the_user_behind_an_email(UserProvider $users): void
    {
        $user = new User('0198f2f0-6d2c-7cf0-a2b8-111111111111', 'author@example.com');
        $users->byEmail('author@example.com')
            ->willReturn($user);

        $this->__invoke(new CurrentUserQuery('author@example.com'))
            ->shouldReturn($user);
    }

    public function it_returns_nothing_for_an_unknown_email(UserProvider $users): void
    {
        $users->byEmail('nobody@example.com')
            ->willReturn(null);

        $this->__invoke(new CurrentUserQuery('nobody@example.com'))
            ->shouldReturn(null);
    }

    #[Trace('[utest->req~email-stored-without-surrounding-whitespace~1]')]
    public function it_looks_the_user_up_under_the_normalised_email(UserProvider $users): void
    {
        $user = new User('0198f2f0-6d2c-7cf0-a2b8-111111111111', 'author@example.com');
        $users->byEmail('author@example.com')
            ->willReturn($user);

        $this->__invoke(new CurrentUserQuery('  author@example.com  '))
            ->shouldReturn($user);
    }
}
