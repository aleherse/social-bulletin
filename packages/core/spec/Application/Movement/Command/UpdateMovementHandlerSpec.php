<?php

declare(strict_types=1);

namespace spec\SocialBulletin\Core\Application\Movement\Command;

use PhpSpec\ObjectBehavior;
use Prophecy\Argument;
use SocialBulletin\Core\Application\Movement\Command\UpdateMovementCommand;
use SocialBulletin\Core\Domain\Helper\Trace;
use SocialBulletin\Core\Domain\Movement\InvalidMovement;
use SocialBulletin\Core\Domain\Movement\Movement;
use SocialBulletin\Core\Domain\Movement\MovementId;
use SocialBulletin\Core\Domain\Movement\MovementNotDraft;
use SocialBulletin\Core\Domain\Movement\MovementNotFound;
use SocialBulletin\Core\Domain\Movement\MovementRepository;
use SocialBulletin\Core\Domain\Movement\MovementStatus;
use SocialBulletin\Core\Domain\User\UserId;

final class UpdateMovementHandlerSpec extends ObjectBehavior
{
    private const ID = '0198f2f0-6d2c-7cf0-a2b8-222222222222';

    private const AUTHOR_ID = '0198f2f0-6d2c-7cf0-a2b8-111111111111';

    public function let(MovementRepository $movements): void
    {
        $this->beConstructedWith($movements);
    }

    #[Trace('[utest->req~edit-updates-draft~1]')]
    public function it_saves_the_edited_draft(
        MovementRepository $movements,
    ): void {
        $movement = self::describedDraft();
        $movements->authorMovement(self::ID, Argument::any())->willReturn($movement);
        $movements->save(Argument::that(
            static fn (Movement $saved): bool => 'Save All the Bees' === $saved->title()
                && MovementStatus::Draft === $saved->status(),
        ))->shouldBeCalled();

        $this->__invoke($this->editCommand());
    }

    public function it_leaves_the_fields_an_edit_payload_omits_untouched(
        MovementRepository $movements,
    ): void {
        $movement = self::describedDraft();
        $movements->authorMovement(self::ID, Argument::any())->willReturn($movement);
        $movements->save(Argument::that(
            static fn (Movement $saved): bool => 'Save All the Bees' === $saved->title()
                && 'cooperative' === $saved->category()
                && 'Málaga' === $saved->location(),
        ))->shouldBeCalled();

        $this->__invoke(UpdateMovementCommand::fromPayload([
            'title' => 'Save All the Bees',
        ], self::AUTHOR_ID, self::ID));
    }

    public function it_clears_a_location_the_edit_payload_sets_to_null(
        MovementRepository $movements,
    ): void {
        $movement = self::describedDraft();
        $movements->authorMovement(self::ID, Argument::any())->willReturn($movement);
        $movements->save(Argument::that(
            static fn (Movement $saved): bool => null === $saved->location(),
        ))->shouldBeCalled();

        // An explicit `null` is a value, not an omission: `hasProperty()` keeps them apart.
        $this->__invoke(UpdateMovementCommand::fromPayload([
            'area' => 'international',
            'location' => null,
        ], self::AUTHOR_ID, self::ID));
    }

    public function it_refuses_to_edit_a_movement_that_left_draft(
        MovementRepository $movements,
    ): void {
        $movement = self::describedDraft();
        $movement->submit();
        $movements->authorMovement(self::ID, Argument::any())->willReturn($movement);
        $movements->save(Argument::any())->shouldNotBeCalled();

        $this->shouldThrow(MovementNotDraft::class)->during('__invoke', [$this->editCommand()]);
    }

    public function it_saves_nothing_when_the_edit_is_invalid(
        MovementRepository $movements,
    ): void {
        $movements->authorMovement(self::ID, Argument::any())->willReturn(self::describedDraft());
        $movements->save(Argument::any())->shouldNotBeCalled();

        $this->shouldThrow(InvalidMovement::class)
            ->during('__invoke', [$this->editCommand(title: '   ')]);
    }

    #[Trace('[utest->req~edit-hides-other-users-movement~1]')]
    public function it_saves_nothing_when_the_repository_hides_the_movement(
        MovementRepository $movements,
    ): void {
        $movements->authorMovement(self::ID, Argument::any())
            ->willThrow(new MovementNotFound('movement.not_found'));
        $movements->save(Argument::any())->shouldNotBeCalled();

        $this->shouldThrow(MovementNotFound::class)->during('__invoke', [$this->editCommand()]);
    }

    private static function describedDraft(): Movement
    {
        return Movement::draft(
            MovementId::from(self::ID),
            UserId::from(self::AUTHOR_ID),
            'Community Gardens for Everyone',
            "## Why\nGardens for all.",
            'cooperative',
            'municipality',
            'Málaga',
        );
    }

    // `string|null` rather than `?string`: PhpSpec's spec loader rejects `?type` parameters.
    private function editCommand(
        string|null $authorId = null,
        string $title = 'Save All the Bees',
        string $description = 'New description.',
        string $category = 'animal_rights',
        string $area = 'region',
        string|null $location = 'Yorkshire',
    ): UpdateMovementCommand {
        return UpdateMovementCommand::fromPayload([
            'title' => $title,
            'description' => $description,
            'category' => $category,
            'area' => $area,
            'location' => $location,
        ], $authorId ?? self::AUTHOR_ID, self::ID);
    }
}
