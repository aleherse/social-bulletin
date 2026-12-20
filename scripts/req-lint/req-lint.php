<?php

declare(strict_types=1);

/*
 * Checks the requirements in docs/specs/<area>/<feature>.md and the specs being promoted (ADR-0032).
 * Converge's last promotion task runs it from the repository root:
 *
 *   php scripts/req-lint/req-lint.php specs/<feature>/spec.md [...]
 *
 * Prints one line per finding; exits 1 when any finding is an error, 2 when a file cannot be read.
 */

namespace SocialBulletin\Scripts\ReqLint;

require_once __DIR__.'/src/Finding.php';
require_once __DIR__.'/src/Requirements.php';
require_once __DIR__.'/src/SpecMapping.php';

$read = static function (string $file): string {
    $contents = is_file($file) ? file_get_contents($file) : false;

    if (false === $contents) {
        fwrite(STDERR, sprintf("req-lint: cannot read %s\n", $file));
        exit(2);
    }

    return $contents;
};

$arguments = is_array($_SERVER['argv'] ?? null) ? $_SERVER['argv'] : [];
$specs = array_values(array_filter(array_slice($arguments, 1), is_string(...)));
$requirementFiles = [];

foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator('docs/specs', \FilesystemIterator::SKIP_DOTS)) as $file) {
    // The top-level files, the README and the glossary, hold no requirements.
    if ($file instanceof \SplFileInfo && 'md' === $file->getExtension() && 'docs/specs' !== $file->getPath()) {
        $requirementFiles[] = $file->getPathname();
    }
}

sort($requirementFiles);
$requirements = new Requirements($read('docs/specs/glossary.md'));
$findings = [];
$ids = [];

foreach ($requirementFiles as $file) {
    $markdown = $read($file);
    array_push($findings, ...$requirements->lint($file, $markdown));
    array_push($ids, ...$requirements->ids($markdown));
}

foreach ($specs as $spec) {
    array_push($findings, ...(new SpecMapping($ids))->lint($spec, $read($spec)));
}

$errors = count(array_filter($findings, static fn (Finding $finding): bool => Finding::ERROR === $finding->severity));

echo implode('', array_map(static fn (Finding $finding): string => $finding."\n", $findings));
printf(
    "req-lint: %d requirement(s) in %d file(s), %d spec(s), %d error(s), %d warning(s)\n",
    count($ids),
    count($requirementFiles),
    count($specs),
    $errors,
    count($findings) - $errors,
);
exit($errors > 0 ? 1 : 0);
