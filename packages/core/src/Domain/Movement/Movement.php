<?php

declare(strict_types=1);

namespace SocialBulletin\Core\Domain\Movement;

use SocialBulletin\Core\Domain\Helper\RecordsEvents;
use SocialBulletin\Core\Domain\Helper\Trace;
use SocialBulletin\Core\Domain\Movement\Events\MovementHasBeenCreated;
use SocialBulletin\Core\Domain\Movement\Events\MovementHasBeenSubmitted;
use SocialBulletin\Core\Domain\Movement\Events\MovementHasBeenUpdated;
use SocialBulletin\Core\Domain\User\UserId;

final class Movement
{
    use RecordsEvents;

    public const TITLE_MAX_LENGTH = 200;

    public const DESCRIPTION_MAX_LENGTH = 20000;

    private \DateTimeImmutable $createdAt;

    private \DateTimeImmutable $updatedAt;

    private function __construct(
        public readonly MovementId $id,
        public readonly UserId $authorId,
        private string $title,
        private string $description,
        private string $category,
        private Area $area,
        private ?string $location,
        private MovementStatus $status,
    ) {
    }

    /**
     * @throws InvalidMovement when any field fails stage validation
     */
    public static function draft(
        MovementId $id,
        UserId $authorId,
        string $title,
        string $description,
        string $category,
        string $area,
        ?string $location,
    ): self {
        $areaValue = self::assertValidFields($title, $description, $category, $area, $location);

        $movement = new self(
            $id,
            $authorId,
            trim($title),
            $description,
            $category,
            $areaValue,
            Area::International === $areaValue ? null : trim((string) $location),
            MovementStatus::Draft,
        );
        $movement->recordThat(new MovementHasBeenCreated($id, $authorId));

        return $movement;
    }

    /**
     * Trusted hydration from persistence; skips draft-time validation.
     */
    public static function restore(
        MovementId $id,
        UserId $authorId,
        string $title,
        string $description,
        string $category,
        Area $area,
        ?string $location,
        MovementStatus $status,
        \DateTimeImmutable $createdAt,
        \DateTimeImmutable $updatedAt,
    ): self {
        $movement = new self(
            $id,
            $authorId,
            $title,
            $description,
            $category,
            $area,
            $location,
            $status,
        );
        $movement->createdAt = $createdAt;
        $movement->updatedAt = $updatedAt;

        return $movement;
    }

    /**
     * @throws MovementNotDraft when the movement already left `draft`
     * @throws InvalidMovement  when any field fails stage validation
     */
    public function edit(
        string $title,
        string $description,
        string $category,
        string $area,
        ?string $location,
    ): void {
        $this->assertDraft();
        $areaValue = self::assertValidFields($title, $description, $category, $area, $location);

        $this->title = trim($title);
        $this->description = $description;
        $this->category = $category;
        $this->area = $areaValue;
        $this->location = Area::International === $areaValue ? null : trim((string) $location);
        $this->recordThat(new MovementHasBeenUpdated($this->id, $this->authorId));
    }

    /**
     * FR-006: `draft` -> `proposed`, only with a non-empty description.
     *
     * @throws MovementNotDraft when the movement already left `draft`
     * @throws InvalidMovement  when the description is still empty
     */
    #[Trace('[impl->req~submit-proposes-described-draft~1]')]
    #[Trace('[impl->req~submit-rejects-empty-description~1]')]
    public function submit(): void
    {
        $this->assertDraft();

        if ('' === trim($this->description)) {
            throw new InvalidMovement([
                'description' => 'movement.description.required',
            ], 'movement.invalid');
        }

        $this->status = MovementStatus::Proposed;
        $this->recordThat(new MovementHasBeenSubmitted($this->id, $this->authorId));
    }

    public function title(): string
    {
        return $this->title;
    }

    public function description(): string
    {
        return $this->description;
    }

    public function category(): string
    {
        return $this->category;
    }

    public function area(): Area
    {
        return $this->area;
    }

    public function location(): ?string
    {
        return $this->location;
    }

    public function status(): MovementStatus
    {
        return $this->status;
    }

    public function createdAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function updatedAt(): \DateTimeImmutable
    {
        return $this->updatedAt;
    }

    /**
     * FR-007: a movement only changes while it is a `draft`.
     *
     * @throws MovementNotDraft when the movement already left `draft`
     */
    #[Trace('[impl->req~submit-rejects-non-draft~1]')]
    private function assertDraft(): void
    {
        if (MovementStatus::Draft !== $this->status) {
            throw new MovementNotDraft('movement.not_draft');
        }
    }

    /**
     * @throws InvalidMovement when any field fails stage validation
     */
    private static function assertValidFields(
        string $title,
        string $description,
        string $category,
        string $area,
        ?string $location,
    ): Area {
        $errors = [];
        $trimmedTitle = trim($title);

        if ('' === $trimmedTitle) {
            $errors['title'] = 'movement.title.blank';
        } elseif (mb_strlen($trimmedTitle) > self::TITLE_MAX_LENGTH) {
            $errors['title'] = 'movement.title.too_long';
        }

        if (mb_strlen($description) > self::DESCRIPTION_MAX_LENGTH) {
            $errors['description'] = 'movement.description.too_long';
        }

        if ('' === $category) {
            $errors['category'] = 'movement.category.blank';
        }

        $areaValue = Area::tryFrom($area);

        if (null === $areaValue) {
            $errors['area'] = 'movement.area.invalid';
            $areaValue = Area::International;
        } elseif (Area::International === $areaValue) {
            if (null !== $location && '' !== trim($location)) {
                $errors['location'] = 'movement.location.forbidden';
            }
        } elseif (null === $location || '' === trim($location)) {
            $errors['location'] = 'movement.location.blank';
        }

        if ([] !== $errors) {
            throw new InvalidMovement($errors, 'movement.invalid');
        }

        return $areaValue;
    }
}
