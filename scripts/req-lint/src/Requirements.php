<?php

declare(strict_types=1);

namespace SocialBulletin\Scripts\ReqLint;

/**
 * Checks the `req` items of OpenFastTrace Markdown for what has one right answer (ADR-0032):
 * a kebab-case ID, exactly one SHALL or SHALL NOT in capitals, and a system from the glossary as subject.
 * The EARS pattern and measurable wording are left to review.
 */
final readonly class Requirements
{
    private const ITEM_ID = '/^`?(?<type>[a-z][a-z0-9]*)~(?<name>[^~#`\s]+)[~#]\d+`?$/';

    private const KEYWORD = '/\bSHALL(?: NOT)?\b/';

    private const KEYWORD_IN_ANOTHER_CASE = '/\b(?!SHALL\b)(?i:shall)\b/';

    private const OTHER_KEYWORD = '/\b(?:MUST|SHOULD|MAY|REQUIRED|RECOMMENDED|OPTIONAL)\b/';

    /**
     * The words between the last comma before the keyword and the keyword, without "then" or "the".
     * MUST and the like, or "shall" in another case, still end the subject: they are reported on their own.
     */
    private const SUBJECT = '/^(?:.*,)?\s*(?i:then\s+)?(?i:the\s+)?(?<subject>[^,]*?)\s+(?:(?i:shall)|MUST|SHOULD|MAY)\b/';

    /**
     * An OFT keyword line, which ends an item's description.
     */
    private const OFT_KEYWORD = '/^(?:Needs|Covers|Rationale|Comment|Depends|Tags|Status):/';

    /**
     * @var list<string>
     */
    private array $systems;

    /**
     * @param string $glossary the glossary's Markdown; its Systems table names the subjects a requirement may have
     */
    public function __construct(string $glossary)
    {
        $this->systems = array_map(self::normalise(...), self::systems($glossary));
    }

    /**
     * @return list<string> the first column of the table under the glossary's "## Systems" heading
     */
    public static function systems(string $glossary): array
    {
        $systems = [];
        $inSystems = false;

        foreach (self::lines($glossary) as $line) {
            if (str_starts_with($line, '## ')) {
                $inSystems = '## Systems' === $line;
            } elseif ($inSystems && 1 === preg_match('/^\|\s*([^|]*?)\s*\|/', $line, $cell)) {
                $systems[] = trim($cell[1], '`* ');
            }
        }

        // Drop the header row and the separator row.
        return array_slice(array_filter($systems, static fn (string $term): bool => 1 !== preg_match('/^:?-*:?$/', $term)), 1);
    }

    /**
     * @return list<string> the IDs of the `req` items a document defines, e.g. `req~submit-draft~1`
     */
    public function ids(string $markdown): array
    {
        return array_column($this->items($markdown), 'id');
    }

    /**
     * @return list<Finding>
     */
    public function lint(string $file, string $markdown): array
    {
        $findings = [];

        foreach ($this->items($markdown) as $item) {
            $at = static fn (string $rule, string $message, int $line = 0, string $severity = Finding::ERROR): Finding => new Finding(
                $file,
                0 === $line ? $item['sentenceLine'] : $line,
                $item['id'],
                $severity,
                $rule,
                $message,
            );
            $sentence = $item['sentence'];

            if (1 !== preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $item['name'])) {
                $findings[] = $at('id', 'the name part of the ID must be kebab-case', $item['line']);
            }

            foreach ($item['tbd'] as $line => $text) {
                $findings[] = $at('tbd', 'open question: '.$text, $line, Finding::WARNING);
            }

            if (1 !== ($keywords = preg_match_all(self::KEYWORD, $sentence))) {
                $findings[] = $at('keyword', sprintf('expected exactly one SHALL or SHALL NOT, found %d', $keywords));
            }

            if (preg_match_all(self::OTHER_KEYWORD, $sentence, $other) > 0) {
                $findings[] = $at('keyword', sprintf('write SHALL or SHALL NOT instead of "%s"', implode('", "', array_unique($other[0]))));
            }

            if (preg_match_all(self::KEYWORD_IN_ANOTHER_CASE, $sentence, $lower) > 0) {
                $findings[] = $at('keyword-case', sprintf('SHALL must be in capitals: "%s"', implode('", "', array_unique($lower[0]))));
            }

            if (1 !== preg_match(self::SUBJECT, $sentence, $subject) || '' === $subject['subject']) {
                $findings[] = $at('glossary-subject', 'no subject found before SHALL');
            } elseif (! in_array(self::normalise($subject['subject']), $this->systems, true)) {
                $findings[] = $at('glossary-subject', sprintf('the subject "%s" is not a system in the glossary', $subject['subject']));
            }
        }

        return $findings;
    }

    /**
     * Splits a document into its `req` items, skipping code fences and `oft:off` regions as OFT does.
     * An item's sentence is its text up to the first OFT keyword line (`Covers:`, `Needs:`, `Comment:` …).
     *
     * @return list<array{id: string, name: string, line: int, sentence: string, sentenceLine: int, tbd: array<int, string>}>
     */
    private function items(string $markdown): array
    {
        $items = [];
        $item = null;
        $inDescription = false;
        $inFence = false;
        $off = false;

        foreach (self::lines($markdown) as $index => $line) {
            $number = $index + 1;

            if (str_starts_with($line, '```')) {
                $inFence = ! $inFence;

                continue;
            }

            if (1 === preg_match('/^<!--\s*oft:(on|off)\s*-->$/', $line, $toggle)) {
                $off = 'off' === $toggle[1];

                continue;
            }

            if ($inFence || $off) {
                continue;
            }

            if (1 === preg_match(self::ITEM_ID, $line, $id) || str_starts_with($line, '#')) {
                if (null !== $item) {
                    $items[] = $item;
                }

                $item = isset($id['type']) && 'req' === $id['type']
                    ? [
                        'id' => trim($line, '`'),
                        'name' => $id['name'],
                        'line' => $number,
                        'sentence' => '',
                        'sentenceLine' => $number,
                        'tbd' => [],
                    ]
                    : null;
                $inDescription = true;

                continue;
            }

            if (null === $item) {
                continue;
            }

            if (1 === preg_match('/\[TBD\b[^\]]*\]?/', $line, $tbd)) {
                $item['tbd'][$number] = $tbd[0];
            }

            $inDescription = $inDescription && 1 !== preg_match(self::OFT_KEYWORD, $line);

            if ($inDescription && '' !== $line) {
                $item['sentenceLine'] = '' === $item['sentence'] ? $number : $item['sentenceLine'];
                $item['sentence'] = ltrim($item['sentence'].' '.$line);
            }
        }

        if (null !== $item) {
            $items[] = $item;
        }

        return $items;
    }

    /**
     * @return list<string> the document's lines, trimmed
     */
    private static function lines(string $markdown): array
    {
        return array_map(trim(...), preg_split('/\R/', $markdown) ?: []);
    }

    private static function normalise(string $term): string
    {
        return strtolower((string) preg_replace('/\s+/', ' ', $term));
    }
}
