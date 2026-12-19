<?php

declare(strict_types=1);

namespace SocialBulletin\Scripts\ReqLint;

/**
 * Checks a Spec Kit spec being promoted (ADR-0032): every functional requirement ends with
 * `→ req~name~N` (several separated by commas) naming requirements that exist, or `→ not promoted: <reason>`.
 */
final readonly class SpecMapping
{
    private const FR_START = '/^[-*]\s+\*\*(?<fr>FR-\d+)\*\*/';

    private const MAPPING = '/→\s*(?:not promoted:\s*\S.*|(?<ids>`?req~[^\s,`]+`?(?:\s*,\s*`?req~[^\s,`]+`?)*))\s*$/u';

    /**
     * @param list<string> $requirementIds the `req` IDs `docs/specs/reqs` defines
     */
    public function __construct(
        private array $requirementIds,
    ) {
    }

    /**
     * @return list<Finding>
     */
    public function lint(string $file, string $markdown): array
    {
        $findings = [];

        foreach ($this->functionalRequirements($markdown) as $line => $text) {
            $fr = 1 === preg_match(self::FR_START, $text, $start) ? $start['fr'] : '';
            $at = static fn (string $message): Finding => new Finding($file, $line, $fr, Finding::ERROR, 'fr-mapping', $message);

            if (1 !== preg_match(self::MAPPING, $text, $mapping)) {
                $findings[] = $at('end the requirement with "→ req~name~N" or "→ not promoted: <reason>"');

                continue;
            }

            foreach (array_filter(preg_split('/[\s,`]+/', $mapping['ids'] ?? '') ?: []) as $id) {
                if (! in_array($id, $this->requirementIds, true)) {
                    $findings[] = $at(sprintf('%s is not a requirement in docs/specs/reqs', $id));
                }
            }
        }

        return $findings;
    }

    /**
     * Each `**FR-NNN**` bullet outside code fences, joined with its indented continuation lines.
     *
     * @return array<int, string> the requirement's text, by the bullet's line number
     */
    private function functionalRequirements(string $markdown): array
    {
        $requirements = [];
        $current = null;
        $inFence = false;

        foreach (preg_split('/\R/', $markdown) ?: [] as $index => $raw) {
            $line = trim($raw);
            $inFence = str_starts_with($line, '```') ? ! $inFence : $inFence;

            if (null !== $current && '' !== $line && 1 === preg_match('/^\s/', $raw) && 1 !== preg_match(self::FR_START, $line)) {
                $requirements[$current] .= ' '.$line;

                continue;
            }

            $current = null;

            if (! $inFence && 1 === preg_match(self::FR_START, $line)) {
                $current = $index + 1;
                $requirements[$current] = $line;
            }
        }

        return $requirements;
    }
}
