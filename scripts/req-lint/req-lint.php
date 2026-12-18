<?php

declare(strict_types=1);

/*
 * Lints the `req` items under the given Markdown files or directories (default docs/specs/reqs)
 * against EARS and BCP 14. Usage: php scripts/req-lint/req-lint.php [--config=scripts/req-lint/req-lint.json] [path ...]
 * Prints one line per finding and exits 1 when any finding is an error.
 */

use SocialBulletin\Scripts\ReqLint\Finding;
use SocialBulletin\Scripts\ReqLint\RequirementLinter;

require __DIR__.'/src/Finding.php';
require __DIR__.'/src/RequirementLinter.php';

$options = getopt('', ['config:'], $restIndex);
$configPath = is_string($options['config'] ?? null) ? $options['config'] : __DIR__.'/req-lint.json';
$paths = array_slice($argv, $restIndex) ?: ['docs/specs/reqs'];

$config = json_decode((string) file_get_contents($configPath), true, flags: JSON_THROW_ON_ERROR);
$glossary = @file_get_contents($config['glossary']);

if (false === $glossary) {
    fwrite(STDERR, sprintf("req-lint: cannot read the glossary %s\n", $config['glossary']));
    exit(2);
}

$linter = new RequirementLinter(RequirementLinter::glossaryTerms($glossary), $config['vague']);
$files = [];

foreach ($paths as $path) {
    if (is_file($path)) {
        $files[] = $path;
    } elseif (is_dir($path)) {
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS));

        foreach ($iterator as $file) {
            if ($file instanceof SplFileInfo && in_array($file->getExtension(), ['md', 'markdown'], true)) {
                $files[] = $file->getPathname();
            }
        }
    } else {
        fwrite(STDERR, sprintf("req-lint: no such file or directory: %s\n", $path));
        exit(2);
    }
}

sort($files);
$counts = [Finding::ERROR => 0, Finding::WARNING => 0];

foreach ($files as $file) {
    foreach ($linter->lint($file, (string) file_get_contents($file)) as $finding) {
        echo $finding, "\n";
        ++$counts[$finding->severity];
    }
}

printf("req-lint: %d file(s), %d error(s), %d warning(s)\n", count($files), $counts[Finding::ERROR], $counts[Finding::WARNING]);
exit($counts[Finding::ERROR] > 0 ? 1 : 0);
