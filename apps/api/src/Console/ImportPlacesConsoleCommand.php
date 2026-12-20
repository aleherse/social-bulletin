<?php

declare(strict_types=1);

namespace App\Console;

use App\Messenger\CommandBus;
use SocialBulletin\Core\Application\Place\Command\ImportPlacesCommand;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand('app:places:import', 'Replace the place lookup data with a newline-delimited GeoJSON file (ADR-0024)')]
final readonly class ImportPlacesConsoleCommand
{
    private const string MEMORY_LIMIT = '512M';

    public function __construct(
        private CommandBus $commandBus,
    ) {
    }

    public function __invoke(
        #[Argument('A local path or an HTTPS URL to one GeoJSON feature per line')]
        string $source,
        OutputInterface $output,
    ): int {
        // The largest boundary (Catalunya: 4.2 MB of GeoJSON) alone takes about 48 MB to decode;
        // the limit leaves room above PHP's default 128 MB for the rest of the import (ADR-0024).
        ini_set('memory_limit', self::MEMORY_LIMIT);
        $started = hrtime(true);

        $this->commandBus->dispatch(ImportPlacesCommand::fromSource($source));

        $output->writeln(sprintf('Places imported in %.1f seconds.', (hrtime(true) - $started) / 1e9));

        return Command::SUCCESS;
    }
}
