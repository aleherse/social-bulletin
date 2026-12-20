<?php

declare(strict_types=1);

namespace SocialBulletin\Scripts\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use SocialBulletin\Scripts\ReqLint\Finding;
use SocialBulletin\Scripts\ReqLint\Requirements;

final class RequirementsTest extends TestCase
{
    private const GLOSSARY = <<<'MD'
        # Glossary

        ## Systems

        | Term       | Definition          |
        |------------|---------------------|
        | API        | The HTTP API.       |
        | `web app`  | The browser client. |

        ## Actors

        | Term | Definition        |
        |------|-------------------|
        | user | A signed-in user. |
        MD;

    /**
     * @return iterable<string, array{string}>
     */
    public static function wellFormed(): iterable
    {
        yield 'ubiquitous' => ['The API SHALL store every movement in UTC.'];
        yield 'event-driven' => ['When an author submits a draft, the API SHALL change its status to `proposed`.'];
        yield 'state-driven' => ['While a movement is not a draft, the web app SHALL NOT show the submit button.'];
        yield 'unwanted behaviour' => ['If an author submits a proposed movement, then the API SHALL reject it with HTTP status 409.'];
        yield 'complex' => ['Where realtime push is configured, while a user is signed in, when a movement changes, the API SHALL publish a notification.'];
        yield 'comma after the keyword' => ['If a field is missing, then the API SHALL reject it with HTTP status 400, with an error for each field.'];
        yield 'subject in any case' => ['The Web App SHALL NOT store the session token.'];
        yield 'spread over several lines' => ["When an author submits a draft,\nthe API SHALL change its status to `proposed`."];
    }

    #[Test]
    #[DataProvider('wellFormed')]
    public function itAcceptsAWellFormedRequirement(string $sentence): void
    {
        self::assertSame([], $this->lint($sentence));
    }

    /**
     * @return iterable<string, array{string, list<string>}>
     */
    public static function malformed(): iterable
    {
        yield 'empty description' => ['', ['keyword', 'glossary-subject']];
        yield 'no keyword' => ['The API stores every movement.', ['keyword', 'glossary-subject']];
        yield 'two keywords' => ['The API SHALL store a movement and SHALL log it.', ['keyword']];
        yield 'MUST instead of SHALL' => ['The API MUST store every movement.', ['keyword', 'keyword']];
        yield 'MAY next to SHALL' => ['The API SHALL store every movement and MAY log it.', ['keyword']];
        yield 'lowercase shall' => ['The API shall store every movement.', ['keyword', 'keyword-case']];
        yield 'mixed-case shall next to a capital one' => ['The API SHALL store what the user Shall enter.', ['keyword-case']];
        yield 'unknown subject' => ['The database SHALL store every movement.', ['glossary-subject']];
        yield 'an actor as subject' => ['The user SHALL see every movement.', ['glossary-subject']];
        yield 'unknown subject after a clause' => ['When a movement changes, the database SHALL store it.', ['glossary-subject']];
        yield 'clause without a comma' => ['When a movement changes the API SHALL publish a notification.', ['glossary-subject']];
        yield 'no subject' => ['SHALL store every movement.', ['glossary-subject']];
    }

    /**
     * @param list<string> $rules
     */
    #[Test]
    #[DataProvider('malformed')]
    public function itReportsEachMistakeAsAnError(string $sentence, array $rules): void
    {
        $findings = $this->lint($sentence);

        self::assertSame($rules, array_map(static fn (Finding $finding): string => $finding->rule, $findings));
        self::assertSame([Finding::ERROR], array_values(array_unique(array_map(static fn (Finding $finding): string => $finding->severity, $findings))));
    }

    #[Test]
    public function itLeavesTheEarsWordingToReview(): void
    {
        self::assertSame([], $this->lint('After a movement changes, then the API SHALL answer fast and log it. It retries'));
    }

    #[Test]
    public function itReportsTheFileLineAndIdOfEachFinding(): void
    {
        [$finding] = $this->lint('The API SHALL store what the user shall enter.');

        self::assertSame('docs/specs/movements/example.md:6: error [keyword-case] req~example~1: SHALL must be in capitals: "shall"', (string) $finding);
    }

    #[Test]
    public function itWarnsAboutAnOpenQuestionOnItsLine(): void
    {
        [$finding] = $this->lint("The API SHALL store every movement.\n\nComment:\n[TBD: for how long?]");

        self::assertSame('docs/specs/movements/example.md:9: warning [tbd] req~example~1: open question: [TBD: for how long?]', (string) $finding);
    }

    #[Test]
    public function itRequiresAKebabCaseName(): void
    {
        $findings = $this->requirements()->lint('example.md', "`req~Store_Movements~1`\n\nThe API SHALL store every movement.\n");

        self::assertSame(['id'], array_map(static fn (Finding $finding): string => $finding->rule, $findings));
    }

    #[Test]
    public function itIgnoresOtherArtifactTypesCodeFencesAndOftOffRegions(): void
    {
        $markdown = <<<'MD'
            `feat~example~1`

            The API shall do anything at all.

            ```
            `req~in-a-fence~1`
            The API shall not be linted.
            ```

            <!-- oft:off -->
            `req~switched-off~1`
            The API shall not be linted either.
            ```
            `req~fence-in-switched-off~1`
            ```
            The API shall not be linted after a fence either.
            <!-- oft:on -->
            MD;

        self::assertSame([], $this->requirements()->lint('example.md', $markdown));
    }

    #[Test]
    public function itListsTheRequirementIdsADocumentDefines(): void
    {
        $markdown = <<<'MD'
            ### Defined
            `req~defined~2`
            The API SHALL store every movement in UTC.

            ### Feature
            `feat~not-a-requirement~1`

            <!-- oft:off -->
            `req~switched-off~1`
            <!-- oft:on -->
            MD;

        self::assertSame(['req~defined~2'], $this->requirements()->ids($markdown));
    }

    #[Test]
    public function itTakesTheSystemsFromTheGlossarysSystemsTableOnly(): void
    {
        self::assertSame(['API', 'web app'], Requirements::systems(self::GLOSSARY));
    }

    /**
     * @return list<Finding>
     */
    private function lint(string $description): array
    {
        $markdown = "# Example\n\n### Example\n`req~example~1`\n\n{$description}\n\nCovers: feat~example~1\n\nNeeds: impl\n";

        return $this->requirements()->lint('docs/specs/movements/example.md', $markdown);
    }

    private function requirements(): Requirements
    {
        return new Requirements(self::GLOSSARY);
    }
}
