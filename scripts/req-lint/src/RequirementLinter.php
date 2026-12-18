<?php

declare(strict_types=1);

namespace SocialBulletin\Scripts\ReqLint;

/**
 * Checks the `req` items of OpenFastTrace Markdown files against EARS and BCP 14.
 * Standard library only, so it runs in the PHP container without Composer.
 */
final class RequirementLinter
{
    /**
     * The keywords a main clause may use, longest first so "MUST NOT" wins over "MUST".
     */
    private const MAIN_KEYWORDS = ['MUST NOT', 'SHOULD NOT', 'MUST', 'SHOULD', 'MAY'];

    /**
     * Every BCP 14 keyword, for counting; "NOT RECOMMENDED" before "RECOMMENDED".
     */
    private const BCP14 = '/\b(?:MUST NOT|SHALL NOT|SHOULD NOT|NOT RECOMMENDED|MUST|SHALL|SHOULD|REQUIRED|RECOMMENDED|MAY|OPTIONAL)\b/';

    /**
     * Any spelling of a BCP 14 keyword that is not all capitals.
     */
    private const NON_CAPITAL_BCP14 = '/\b(?!(?:MUST|SHALL|SHOULD|MAY|REQUIRED|RECOMMENDED|OPTIONAL)\b)(?i:must|shall|should|may|required|recommended|optional)\b/';

    private const OFT_KEYWORDS = '/^(Needs|Covers|Rationale|Comment|Depends|Tags|Status|Description):/';

    private const ITEM_ID = '/^`?(?<type>[a-z][a-z0-9]*)~(?<name>[^~#`\s]+)(?:~|#)(?<revision>\d+)`?$/';

    /**
     * Clause order of a complex requirement: Where, then While, then When or If.
     */
    private const CLAUSE_RANK = [
        'where' => 0,
        'while' => 1,
        'when' => 2,
        'if' => 2,
    ];

    private const PATTERN_NAMES = [
        'where' => 'optional feature',
        'while' => 'state-driven',
        'when' => 'event-driven',
        'if' => 'unwanted behaviour',
    ];

    /**
     * @param list<string> $glossaryTerms terms a subject may name, in any letter case
     * @param list<string> $vagueWords    words and phrases a requirement must not use
     */
    public function __construct(
        private readonly array $glossaryTerms,
        private readonly array $vagueWords,
    ) {
    }

    /**
     * @return list<string> the terms in the first column of every table of a glossary
     */
    public static function glossaryTerms(string $markdown): array
    {
        $terms = [];

        foreach (preg_split('/\R/', $markdown) ?: [] as $line) {
            if (1 !== preg_match('/^\|\s*([^|]+?)\s*\|/', $line, $match)) {
                continue;
            }

            $term = trim(str_replace(['`', '*'], '', $match[1]));

            if ('' === $term || 'Term' === $term || 1 === preg_match('/^:?-+:?$/', $term)) {
                continue;
            }

            $terms[] = $term;
        }

        return $terms;
    }

    /**
     * @return list<Finding>
     */
    public function lint(string $file, string $markdown): array
    {
        $findings = [];

        foreach ($this->items($markdown) as $item) {
            array_push($findings, ...$this->lintItem($file, $item));
        }

        return $findings;
    }

    /**
     * @return list<string> the IDs of the `req` items a document defines, e.g. `req~submit-draft~1`
     */
    public function requirementIds(string $markdown): array
    {
        return array_column($this->items($markdown), 'id');
    }

    /**
     * Splits a document into its `req` items, skipping code fences and `oft:off` regions as OFT does.
     *
     * @return list<array{id: string, name: string, line: int, sentence: string, sentenceLine: int, hasRationale: bool, tbd: list<array{line: int, text: string}>}>
     */
    private function items(string $markdown): array
    {
        $items = [];
        $current = null;
        $inFence = false;
        $scanning = true;
        $section = 'description';

        foreach (preg_split('/\R/', $markdown) ?: [] as $index => $raw) {
            $number = $index + 1;
            $line = trim($raw);

            if (str_starts_with($line, '```')) {
                $inFence = ! $inFence;

                continue;
            }

            if (1 === preg_match('/^<!--\s*oft:(on|off)\s*-->$/', $line, $toggle)) {
                $scanning = 'on' === $toggle[1];

                continue;
            }

            if ($inFence || ! $scanning) {
                continue;
            }

            if (1 === preg_match(self::ITEM_ID, $line, $id)) {
                if (null !== $current) {
                    $items[] = $current;
                }

                $current = 'req' === $id['type'] ? [
                    'id' => trim($line, '`'),
                    'name' => $id['name'],
                    'line' => $number,
                    'sentence' => '',
                    'sentenceLine' => $number,
                    'hasRationale' => false,
                    'tbd' => [],
                ] : null;
                $section = 'description';

                continue;
            }

            if (null === $current) {
                continue;
            }

            if (str_starts_with($line, '#')) {
                $items[] = $current;
                $current = null;

                continue;
            }

            if (1 === preg_match('/\[TBD\b[^\]]*\]?/', $line, $tbd)) {
                $current['tbd'][] = [
                    'line' => $number,
                    'text' => $tbd[0],
                ];
            }

            if (1 === preg_match(self::OFT_KEYWORDS, $line, $keyword)) {
                $section = strtolower($keyword[1]);
                $current['hasRationale'] = $current['hasRationale'] || 'rationale' === $section;
                $line = trim(substr($line, strlen($keyword[0])));
            }

            if ('description' === $section && '' !== $line) {
                if ('' === $current['sentence']) {
                    $current['sentenceLine'] = $number;
                }

                $current['sentence'] = trim($current['sentence'].' '.$line);
            }
        }

        if (null !== $current) {
            $items[] = $current;
        }

        return $items;
    }

    /**
     * @param array{id: string, name: string, line: int, sentence: string, sentenceLine: int, hasRationale: bool, tbd: list<array{line: int, text: string}>} $item
     *
     * @return list<Finding>
     */
    private function lintItem(string $file, array $item): array
    {
        $findings = [];
        $at = fn (string $severity, string $rule, string $message, ?int $line = null): Finding => new Finding(
            $file,
            $line ?? $item['sentenceLine'],
            $item['id'],
            $severity,
            $rule,
            $message,
        );

        if (1 !== preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $item['name'])) {
            $findings[] = $at(Finding::ERROR, 'id', 'the name part of the ID must be kebab-case', $item['line']);
        }

        foreach ($item['tbd'] as $tbd) {
            $findings[] = $at(Finding::WARNING, 'tbd', 'open question: '.$tbd['text'], $tbd['line']);
        }

        $sentence = $item['sentence'];

        if ('' === $sentence) {
            return [...$findings, $at(Finding::ERROR, 'ears-pattern', 'the requirement has no normative sentence')];
        }

        $keywords = preg_match_all(self::BCP14, $sentence, $found) ?: 0;

        if (1 !== $keywords) {
            $findings[] = $at(Finding::ERROR, 'bcp14-keyword', sprintf(
                'expected exactly one BCP 14 keyword in capitals, found %d%s',
                $keywords,
                0 === $keywords ? '' : ' ('.implode(', ', $found[0]).')',
            ));
        }

        if (preg_match_all(self::NON_CAPITAL_BCP14, $sentence, $lower) > 0) {
            $findings[] = $at(Finding::ERROR, 'bcp14-case', sprintf(
                'BCP 14 keywords must be in capitals: "%s"',
                implode('", "', array_unique($lower[0])),
            ));
        }

        foreach ($this->vagueWords as $vague) {
            if (1 === preg_match('/(?<![\w-])'.preg_quote($vague, '/').'(?![\w-])/i', $sentence)) {
                $findings[] = $at(Finding::ERROR, 'vague-word', sprintf('"%s" is not measurable', $vague));
            }
        }

        if (1 === preg_match('/\bSHOULD\b/', $sentence) && ! $item['hasRationale']) {
            $findings[] = $at(Finding::ERROR, 'should-rationale', 'SHOULD and SHOULD NOT need a "Rationale:" saying when deviating is acceptable');
        }

        $clause = $this->mainClause($sentence, false);

        if (is_string($clause)) {
            // A keyword in the wrong case is already reported; parse past it so the other checks still run.
            $lenient = $this->mainClause($sentence, true);

            if (is_string($lenient) || [] === array_filter($findings, static fn (Finding $finding): bool => 'bcp14-case' === $finding->rule)) {
                return [...$findings, $at(Finding::ERROR, 'ears-pattern', $clause)];
            }

            $clause = $lenient;
        }

        if (! $this->isGlossaryTerm($clause['subject'])) {
            $findings[] = $at(Finding::ERROR, 'glossary-subject', sprintf(
                'the subject "%s" is not a term in the glossary',
                $clause['subject'],
            ));
        }

        if (1 === preg_match('/\s(and|or)\s/', $clause['response'], $conjunction)) {
            $findings[] = $at(Finding::WARNING, 'compound-response', sprintf(
                'the response contains "%s": split it if it states more than one response',
                $conjunction[1],
            ));
        }

        return $findings;
    }

    /**
     * Parses one EARS sentence: optional Where/While/When/If clauses in that order, then
     * "the <subject> <KEYWORD> <response>." ("then the …" after an If clause).
     *
     * With $anyCase, a keyword in any letter case opens the main clause.
     *
     * @return array{pattern: string, subject: string, keyword: string, response: string}|string the parts, or what is wrong
     */
    private function mainClause(string $sentence, bool $anyCase): array|string
    {
        if (! str_ends_with($sentence, '.')) {
            return 'the sentence must end with a full stop';
        }

        $body = substr($sentence, 0, -1);

        if (1 === preg_match('/[.!?]\s+[A-Z]/', $body)) {
            return 'the description must be exactly one sentence';
        }

        $keywords = implode('|', self::MAIN_KEYWORDS);

        if (1 !== preg_match('/^(?<head>.*?)\s(?<keyword>'.$keywords.')\s(?<response>.+)$/'.($anyCase ? 'i' : ''), $body, $parts)) {
            return 'no main clause "the <system> MUST|MUST NOT|SHOULD|SHOULD NOT|MAY <response>" found';
        }

        $head = $parts['head'];
        $split = strrpos($head, ', ');
        $preamble = false === $split ? '' : substr($head, 0, $split);
        $subjectPhrase = false === $split ? $head : substr($head, $split + 2);

        $clauses = '' === $preamble ? [] : preg_split('/,\s+(?=(?i:where|while|when|if)\s)/', $preamble);
        $kinds = [];

        foreach ($clauses ?: [] as $index => $text) {
            if (1 !== preg_match('/^(?<word>where|while|when|if)\s\S/i', $text, $opening)) {
                return sprintf('the clause "%s" must open with Where, While, When or If', $text);
            }

            $word = strtolower($opening['word']);
            $expected = 0 === $index ? ucfirst($word) : $word;

            if ($opening['word'] !== $expected) {
                return sprintf('"%s" must be written "%s" here', $opening['word'], $expected);
            }

            if ([] !== $kinds && self::CLAUSE_RANK[$word] <= self::CLAUSE_RANK[end($kinds)]) {
                return sprintf(
                    'the "%s" clause is out of order: use Where, then While, then one When or If',
                    ucfirst($word),
                );
            }

            $kinds[] = $word;
        }

        $hasIf = in_array('if', $kinds, true);
        $opening = [] === $kinds ? 'The ' : ($hasIf ? 'then the ' : 'the ');

        if (! str_starts_with($subjectPhrase, $opening)) {
            if ([] === $kinds && 1 === preg_match('/^(?i:where|while|when|if)\s/', $subjectPhrase)) {
                return 'a precondition clause must be followed by ", the <system> …"';
            }

            if ($hasIf && str_starts_with($subjectPhrase, 'the ')) {
                return 'after an If clause the main clause must start with "then the"';
            }

            if (! $hasIf && str_starts_with($subjectPhrase, 'then ')) {
                return '"then" belongs only after an If clause';
            }

            return sprintf('the main clause must start with "%s<system>"', $opening);
        }

        return [
            'pattern' => match (count($kinds)) {
                0 => 'ubiquitous',
                1 => self::PATTERN_NAMES[$kinds[0]],
                default => 'complex',
            },
            'subject' => substr($subjectPhrase, strlen($opening)),
            'keyword' => $parts['keyword'],
            'response' => $parts['response'],
        ];
    }

    private function isGlossaryTerm(string $subject): bool
    {
        $normalised = strtolower((string) preg_replace('/\s+/', ' ', $subject));

        foreach ($this->glossaryTerms as $term) {
            if (strtolower($term) === $normalised) {
                return true;
            }
        }

        return false;
    }
}
