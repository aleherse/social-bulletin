<?php

declare(strict_types=1);

namespace SocialBulletin\Scripts\Tests;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use SocialBulletin\Scripts\ReqLint\Finding;
use SocialBulletin\Scripts\ReqLint\SpecMappingLinter;

final class SpecMappingLinterTest extends TestCase
{
    private const REQUIREMENT_IDS = ['req~create-movement~1', 'req~create-needs-session~2'];

    #[Test]
    public function itAcceptsRequirementsThatNameTheirRequirementsOrAReason(): void
    {
        $findings = $this->lint(new SpecMappingLinter(), 'Implemented', <<<'MD'
            - **FR-001**: The system MUST allow signed-in users to create a movement
              with a title and a category. → req~create-movement~1, `req~create-needs-session~2`
            - **FR-002**: The form SHOULD remember the last category. → not promoted: dropped during clarification
            MD);

        self::assertSame([], $findings);
    }

    #[Test]
    public function itReportsARequirementWithoutAMapping(): void
    {
        $findings = $this->lint(new SpecMappingLinter(), 'Implemented', <<<'MD'
            - **FR-001**: The system MUST allow signed-in users to create a movement. → req~create-movement~1
            - **FR-002**: The system MUST notify followers
              when a movement is published.
            MD);

        self::assertSame(
            ['specs/001-example/spec.md:12: error [fr-mapping] FR-002: end the requirement with "→ req~name~N" or "→ not promoted: <reason>"'],
            array_map(strval(...), $findings),
        );
    }

    #[Test]
    public function itReportsAReasonlessSkip(): void
    {
        $findings = $this->lint(new SpecMappingLinter(), 'Implemented', '- **FR-001**: The system MUST notify followers. → not promoted:');

        self::assertSame(['fr-mapping'], array_map(static fn (Finding $finding): string => $finding->rule, $findings));
    }

    #[Test]
    public function itLeavesAMergedSpecAloneWhenItsRequirementsChangeLater(): void
    {
        $findings = $this->lint(new SpecMappingLinter(), 'Implemented', '- **FR-001**: The system MUST notify followers. → req~removed-since~1');

        self::assertSame([], $findings);
    }

    #[Test]
    public function itIgnoresASpecThatIsNotImplemented(): void
    {
        self::assertSame([], $this->lint(new SpecMappingLinter(), 'In Progress', '- **FR-001**: The system MUST notify followers.'));
    }

    #[Test]
    public function itIgnoresRequirementsInsideACodeFence(): void
    {
        $findings = $this->lint(new SpecMappingLinter(), 'Implemented', <<<'MD'
            ```markdown
            - **FR-001**: System MUST [specific capability]
            ```
            MD);

        self::assertSame([], $findings);
    }

    #[Test]
    public function itChecksASpecBeingPromotedWhateverItsStatus(): void
    {
        $findings = $this->lint(new SpecMappingLinter(self::REQUIREMENT_IDS), 'In Progress', '- **FR-001**: The system MUST notify followers.');

        self::assertSame(['fr-mapping'], array_map(static fn (Finding $finding): string => $finding->rule, $findings));
    }

    #[Test]
    public function itReportsAPromotedMappingToAnUnknownRequirementOrRevision(): void
    {
        $findings = $this->lint(new SpecMappingLinter(self::REQUIREMENT_IDS), 'In Progress', <<<'MD'
            - **FR-001**: The system MUST allow signed-in users to create a movement. → req~create-movement~2, req~missing~1
            - **FR-002**: The system MUST require a session. → `req~create-needs-session~2`
            MD);

        self::assertSame(
            [
                'specs/001-example/spec.md:11: error [fr-mapping] FR-001: req~create-movement~2 is not a requirement in docs/specs/reqs',
                'specs/001-example/spec.md:11: error [fr-mapping] FR-001: req~missing~1 is not a requirement in docs/specs/reqs',
            ],
            array_map(strval(...), $findings),
        );
    }

    /**
     * @return list<Finding>
     */
    private function lint(SpecMappingLinter $linter, string $status, string $requirements): array
    {
        $markdown = <<<MD
            # Feature Specification: Example

            **Status**: {$status}

            ## Requirements

            ### Functional Requirements

            Every requirement below is numbered.

            {$requirements}

            ## Success Criteria
            MD;

        return $linter->lint('specs/001-example/spec.md', $markdown);
    }
}
