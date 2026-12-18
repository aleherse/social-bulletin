<?php

declare(strict_types=1);

namespace SocialBulletin\Core\Domain\Helper;

use Webmozart\Assert\Assert;

/**
 * Links the element it marks to an OpenFastTrace specification item under docs/specs.
 *
 * OFT does not parse PHP: it finds the tag by its text, so the tag MUST stay one string
 * literal of the form `[<type>->req~<name>~<revision>]` on the attribute's own line.
 */
#[\Attribute(\Attribute::TARGET_CLASS | \Attribute::TARGET_METHOD | \Attribute::TARGET_FUNCTION | \Attribute::TARGET_CLASS_CONSTANT | \Attribute::IS_REPEATABLE)]
final readonly class Trace
{
    public const string TAG_PATTERN = '/^\[[a-z]+->[a-z]+~[a-z0-9]+(?:-[a-z0-9]+)*~\d+\]$/';

    public function __construct(
        public string $tag,
    ) {
        Assert::regex($tag, self::TAG_PATTERN, 'Expected an OpenFastTrace tag of the form "[<type>->req~<name>~<revision>]", got %s.');
    }
}
