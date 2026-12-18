<?php

declare(strict_types=1);

/*
 * Lints the `req` items under the given Markdown files or directories (default: the config's `requirements`)
 * against EARS and BCP 14, then checks that every Implemented spec under the config's `specs` maps each
 * functional requirement to requirements or a reason (ADR-0032).
 * `--spec=<spec.md>` (repeatable) checks a spec being promoted: whatever its status, its mapped IDs must exist.
 * Usage: php scripts/req-lint/req-lint.php [--config=scripts/req-lint/req-lint.json] [--spec=<spec.md> ...] [path ...]
 * Prints one line per finding and exits 1 when any finding is an error.
 */

use SocialBulletin\Scripts\ReqLint\Finding;
use SocialBulletin\Scripts\ReqLint\RequirementLinter;
use SocialBulletin\Scripts\ReqLint\SpecMappingLinter;

require __DIR__.'/src/Finding.php';
require __DIR__.'/src/RequirementLinter.php';
require __DIR__.'/src/SpecMappingLinter.php';

/**
 * @return list<string> the files a path names whose name matches, sorted; exits when the path does not exist
 */
function markdownFiles(string $path, string $name = '/\.(md|markdown)$/'): array
{
    if (is_file($path)) {
        return [$path];
    }

    if (! is_dir($path)) {
        fwrite(STDERR, sprintf("req-lint: no such file or directory: %s\n", $path));
        exit(2);
    }

    $files = [];

    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS)) as $file) {
        if ($file instanceof SplFileInfo && 1 === preg_match($name, $file->getFilename())) {
            $files[] = $file->getPathname();
        }
    }

    sort($files);

    return $files;
}

$options = getopt('', ['config:', 'spec:'], $restIndex);
$configPath = is_string($options['config'] ?? null) ? $options['config'] : __DIR__.'/req-lint.json';
$config = json_decode((string) file_get_contents($configPath), true, flags: JSON_THROW_ON_ERROR);
$paths = array_slice($argv, $restIndex) ?: [$config['requirements']];
$glossary = @file_get_contents($config['glossary']);

if (false === $glossary) {
    fwrite(STDERR, sprintf("req-lint: cannot read the glossary %s\n", $config['glossary']));
    exit(2);
}

$linter = new RequirementLinter(RequirementLinter::glossaryTerms($glossary), $config['vague']);
$counts = [
    Finding::ERROR => 0,
    Finding::WARNING => 0,
];
$report = static function (Finding $finding) use (&$counts): void {
    echo $finding, "\n";
    ++$counts[$finding->severity];
};

$files = array_values(array_unique(array_merge(...array_map(markdownFiles(...), $paths))));

foreach ($files as $file) {
    array_map($report, $linter->lint($file, (string) file_get_contents($file)));
}

$promoted = array_merge([], ...array_map(markdownFiles(...), (array) ($options['spec'] ?? [])));
$requirementIds = [];

if ([] !== $promoted) {
    foreach (markdownFiles($config['requirements']) as $file) {
        array_push($requirementIds, ...$linter->requirementIds((string) file_get_contents($file)));
    }
}

$merged = array_filter(
    markdownFiles($config['specs'], '/^spec\.md$/'),
    static fn (string $spec): bool => ! in_array(realpath($spec), array_map(realpath(...), $promoted), true),
);
$checks = [[new SpecMappingLinter(), $merged], [new SpecMappingLinter($requirementIds), $promoted]];

foreach ($checks as [$mapping, $specs]) {
    foreach ($specs as $spec) {
        array_map($report, $mapping->lint($spec, (string) file_get_contents($spec)));
    }
}

printf(
    "req-lint: %d requirement file(s), %d spec(s), %d error(s), %d warning(s)\n",
    count($files),
    count($merged) + count($promoted),
    $counts[Finding::ERROR],
    $counts[Finding::WARNING],
);
exit($counts[Finding::ERROR] > 0 ? 1 : 0);
