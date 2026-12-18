<?php

declare(strict_types=1);

namespace spec\SocialBulletin\Core\Domain\Helper;

use PhpSpec\ObjectBehavior;

/*
 * The tags are assembled with sprintf so OpenFastTrace, which scans this file
 * as text, does not read them as coverage of real requirements.
 */
final class TraceSpec extends ObjectBehavior
{
    public function it_keeps_an_openfasttrace_tag(): void
    {
        $tag = sprintf('[%s->%s]', 'impl', 'req~submit-movement~1');
        $this->beConstructedWith($tag);

        $this->tag->shouldBe($tag);
    }

    public function it_rejects_a_bare_requirement_id(): void
    {
        $this->beConstructedWith('req~submit-movement~1');

        $this->shouldThrow(\InvalidArgumentException::class)->duringInstantiation();
    }

    public function it_rejects_a_tag_without_a_revision(): void
    {
        $this->beConstructedWith(sprintf('[%s->%s]', 'impl', 'req~submit-movement'));

        $this->shouldThrow(\InvalidArgumentException::class)->duringInstantiation();
    }

    public function it_rejects_text_around_the_tag(): void
    {
        $this->beConstructedWith(sprintf('covers [%s->%s]', 'impl', 'req~submit-movement~1'));

        $this->shouldThrow(\InvalidArgumentException::class)->duringInstantiation();
    }
}
