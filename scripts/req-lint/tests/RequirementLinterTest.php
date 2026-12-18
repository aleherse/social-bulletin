<?php

declare(strict_types=1);

namespace SocialBulletin\Scripts\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use SocialBulletin\Scripts\ReqLint\Finding;
use SocialBulletin\Scripts\ReqLint\RequirementLinter;

final class RequirementLinterTest extends TestCase
{
    private const GLOSSARY = <<<'MD'
        # Glossary

        | Term    | Definition          |
        |---------|---------------------|
        | API     | The HTTP API.       |
        | web app | The browser client. |
        | `MovementChanged` notification | A realtime message. |
        MD;

    /**
     * @return iterable<string, array{string}>
     */
    public static function wellFormed(): iterable
    {
        yield 'ubiquitous' => ['The API MUST store every movement in UTC.'];
        yield 'event-driven' => ['When an author submits a draft, the API MUST change its status to `proposed`.'];
        yield 'state-driven' => ['While a movement is not a draft, the web app MUST NOT show the submit button.'];
        yield 'unwanted behaviour' => ['If an author submits a proposed movement, then the API MUST reject it with HTTP status 409.'];
        yield 'optional feature' => ['Where realtime push is configured, the API MAY publish a notification.'];
        yield 'complex' => ['Where realtime push is configured, while a user is signed in, when a movement changes, the API MUST publish a notification.'];
        yield 'complex with If' => ['While a user is signed in, if the publish fails, then the API MUST answer with HTTP status 502.'];
        yield 'subject in any case' => ['The Web App MUST NOT store the session token.'];
    }

    #[Test]
    #[DataProvider('wellFormed')]
    public function itAcceptsEachEarsPattern(string $sentence): void
    {
        self::assertSame([], $this->lint($sentence));
    }

    #[Test]
    public function itJoinsASentenceSpreadOverSeveralLines(): void
    {
        $findings = $this->lint("When an author submits a draft,\nthe API MUST change its status to `proposed`.");

        self::assertSame([], $findings);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function malformed(): iterable
    {
        yield 'no keyword' => ['The API stores every movement.', 'bcp14-keyword'];
        yield 'two keywords' => ['The API MUST store a movement and MAY log it.', 'bcp14-keyword'];
        yield 'lowercase should' => ['The API should store every movement.', 'bcp14-case'];
        yield 'lowercase must next to a capital one' => ['The API MUST store what the user must enter.', 'bcp14-case'];
        yield 'vague word' => ['The API MUST answer fast.', 'vague-word'];
        yield 'escape clause' => ['The API MUST store every movement if possible.', 'vague-word'];
        yield 'unknown subject' => ['The database MUST store every movement.', 'glossary-subject'];
        yield 'clauses out of order' => ['When a movement changes, while a user is signed in, the API MUST publish a notification.', 'ears-pattern'];
        yield 'If without then' => ['If the publish fails, the API MUST answer with HTTP status 502.', 'ears-pattern'];
        yield 'then without If' => ['When a movement changes, then the API MUST publish a notification.', 'ears-pattern'];
        yield 'clause without a comma' => ['When a movement changes the API MUST publish a notification.', 'ears-pattern'];
        yield 'unknown opening word' => ['After a movement changes, the API MUST publish a notification.', 'ears-pattern'];
        yield 'capitalised later clause' => ['Where realtime push is configured, When a movement changes, the API MUST publish a notification.', 'ears-pattern'];
        yield 'two sentences' => ['The API MUST store every movement. It MUST log it.', 'ears-pattern'];
        yield 'no full stop' => ['The API MUST store every movement', 'ears-pattern'];
        yield 'SHOULD without rationale' => ['The API SHOULD answer within 200 ms.', 'should-rationale'];
    }

    #[Test]
    #[DataProvider('malformed')]
    public function itReportsEachMistakeAsAnError(string $sentence, string $rule): void
    {
        $findings = $this->lint($sentence);

        self::assertContains($rule, array_map(static fn (Finding $finding): string => $finding->rule, $findings));
        self::assertContains(Finding::ERROR, array_map(static fn (Finding $finding): string => $finding->severity, $findings));
    }

    #[Test]
    public function itReportsEveryProblemOfABadRequirement(): void
    {
        $rules = array_map(
            static fn (Finding $finding): string => $finding->rule,
            $this->lint('The database should respond fast.'),
        );

        self::assertEqualsCanonicalizing(['bcp14-keyword', 'bcp14-case', 'vague-word', 'glossary-subject'], $rules);
    }

    #[Test]
    public function itAsksForARationaleEvenWhenThePatternIsWrong(): void
    {
        $rules = array_map(
            static fn (Finding $finding): string => $finding->rule,
            $this->lint('If the publish fails, the API SHOULD retry it.'),
        );

        self::assertEqualsCanonicalizing(['should-rationale', 'ears-pattern'], $rules);
    }

    #[Test]
    public function itAcceptsShouldWithARationale(): void
    {
        $findings = $this->lint("The API SHOULD answer within 200 ms.\n\nRationale:\nSlower answers are acceptable while the database wakes up.");

        self::assertSame([], $findings);
    }

    #[Test]
    public function itWarnsAboutACompoundResponse(): void
    {
        [$finding] = $this->lint('When an author submits a draft, the API MUST store it and notify the author.');

        self::assertSame(Finding::WARNING, $finding->severity);
        self::assertSame('compound-response', $finding->rule);
    }

    #[Test]
    public function itWarnsAboutAnOpenQuestionOnItsLine(): void
    {
        [$finding] = $this->lint("The API MUST store every movement.\n\nComment:\n[TBD: for how long?]");

        self::assertSame(Finding::WARNING, $finding->severity);
        self::assertSame('tbd', $finding->rule);
        self::assertSame(9, $finding->line);
    }

    #[Test]
    public function itReportsTheFileLineAndIdOfEachFinding(): void
    {
        [$finding] = $this->lint('The API MUST store what the user should enter.');

        self::assertSame('docs/specs/reqs/example.md:6: error [bcp14-case] req~example~1: BCP 14 keywords must be in capitals: "should"', (string) $finding);
    }

    #[Test]
    public function itRequiresAKebabCaseName(): void
    {
        $findings = $this->linter()->lint('example.md', "`req~Store_Movements~1`\n\nThe API MUST store every movement.\n");

        self::assertSame(['id'], array_map(static fn (Finding $finding): string => $finding->rule, $findings));
    }

    #[Test]
    public function itIgnoresOtherArtifactTypesCodeFencesAndOftOffRegions(): void
    {
        $markdown = <<<'MD'
            `feat~example~1`

            The API should do anything at all.

            ```
            `req~in-a-fence~1`
            The API should not be linted.
            ```

            <!-- oft:off -->
            `req~switched-off~1`
            The API should not be linted either.
            <!-- oft:on -->
            MD;

        self::assertSame([], $this->linter()->lint('example.md', $markdown));
    }

    #[Test]
    public function itListsTheRequirementIdsADocumentDefines(): void
    {
        $markdown = <<<'MD'
            ### Defined
            `req~defined~2`
            The API MUST store every movement in UTC.

            ### Feature
            `feat~not-a-requirement~1`

            <!-- oft:off -->
            `req~switched-off~1`
            <!-- oft:on -->
            MD;

        self::assertSame(['req~defined~2'], $this->linter()->requirementIds($markdown));
    }

    #[Test]
    public function itReadsTheFirstColumnOfEveryGlossaryTable(): void
    {
        self::assertSame(['API', 'web app', 'MovementChanged notification'], RequirementLinter::glossaryTerms(self::GLOSSARY));
    }

    /**
     * @return list<Finding>
     */
    private function lint(string $description): array
    {
        $markdown = "# Example\n\n### Example\n`req~example~1`\n\n{$description}\n\nCovers: feat~example~1\n\nNeeds: impl\n";

        return $this->linter()->lint('docs/specs/reqs/example.md', $markdown);
    }

    private function linter(): RequirementLinter
    {
        return new RequirementLinter(RequirementLinter::glossaryTerms(self::GLOSSARY), ['fast', 'if possible']);
    }
}
