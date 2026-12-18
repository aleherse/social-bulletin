<?php

declare(strict_types=1);

namespace SocialBulletin\Scripts\ReqLint;

/**
 * Checks that every functional requirement of an Implemented Spec Kit spec says where it went (ADR-0032):
 * `→ req~name~N` (several separated by commas) for the requirements it became, or `→ not promoted: <reason>`.
 *
 * A merged spec is history, so by default only the presence of a mapping is checked: the requirements it names
 * may later change or go. Given the current requirement IDs, it checks a spec being promoted instead:
 * whatever its status, and every ID it names must exist.
 */
final class SpecMappingLinter
{
    private const RULE = 'fr-mapping';

    private const FR_START = '/^[-*]\s+\*\*(?<fr>FR-\d+)\*\*/';

    private const MAPPING = '/→\s*(?:(?<skip>not promoted:\s*\S.*)|(?<ids>`?req~[^\s,`]+`?(?:\s*,\s*`?req~[^\s,`]+`?)*))\s*$/u';

    /**
     * @param list<string>|null $requirementIds the `req` IDs `docs/specs/reqs` defines, when promoting
     */
    public function __construct(
        private readonly ?array $requirementIds = null,
    ) {
    }

    /**
     * @return list<Finding>
     */
    public function lint(string $file, string $markdown): array
    {
        $lines = preg_split('/\R/', $markdown) ?: [];

        if (null === $this->requirementIds && 'Implemented' !== $this->status($lines)) {
            return [];
        }

        $findings = [];

        foreach ($this->functionalRequirements($lines) as $requirement) {
            $at = fn (string $message): Finding => new Finding($file, $requirement['line'], $requirement['fr'], Finding::ERROR, self::RULE, $message);

            if (1 !== preg_match(self::MAPPING, $requirement['text'], $mapping)) {
                $findings[] = $at('end the requirement with "→ req~name~N" or "→ not promoted: <reason>"');

                continue;
            }

            if ('' !== $mapping['skip'] || null === $this->requirementIds) {
                continue;
            }

            foreach (preg_split('/\s*,\s*/', $mapping['ids']) ?: [] as $id) {
                $id = trim($id, '`');

                if (! in_array($id, $this->requirementIds, true)) {
                    $findings[] = $at(sprintf('%s is not a requirement in docs/specs/reqs', $id));
                }
            }
        }

        return $findings;
    }

    /**
     * @param list<string> $lines
     */
    private function status(array $lines): ?string
    {
        foreach ($lines as $line) {
            if (1 === preg_match('/^\*\*Status\*\*:\s*(.+?)\s*$/', trim($line), $match)) {
                return $match[1];
            }
        }

        return null;
    }

    /**
     * Collects each `**FR-NNN**` bullet with its indented continuation lines, outside code fences.
     *
     * @param list<string> $lines
     *
     * @return list<array{fr: string, line: int, text: string}>
     */
    private function functionalRequirements(array $lines): array
    {
        $requirements = [];
        $current = null;
        $inFence = false;

        foreach ($lines as $index => $raw) {
            $line = trim($raw);

            if (str_starts_with($line, '```')) {
                $inFence = ! $inFence;
            }

            $continues = null !== $current && '' !== $line && 1 === preg_match('/^\s/', $raw) && 1 !== preg_match(self::FR_START, $line);

            if ($continues) {
                $current['text'] .= ' '.$line;

                continue;
            }

            if (null !== $current) {
                $requirements[] = $current;
                $current = null;
            }

            if (! $inFence && 1 === preg_match(self::FR_START, $line, $match)) {
                $current = [
                    'fr' => $match['fr'],
                    'line' => $index + 1,
                    'text' => $line,
                ];
            }
        }

        if (null !== $current) {
            $requirements[] = $current;
        }

        return $requirements;
    }
}
