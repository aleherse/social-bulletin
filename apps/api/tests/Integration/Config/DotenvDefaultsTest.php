<?php

declare(strict_types=1);

namespace App\Tests\Integration\Config;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Dotenv\Dotenv;

/**
 * `.env` ships in the Lambda package, so a default there can shadow or mix with what Lambda provides.
 */
final class DotenvDefaultsTest extends TestCase
{
    public function testTheSharedDefaultsLeaveAwsCredentialsAndRegionToTheEnvironment(): void
    {
        $contents = file_get_contents(__DIR__.'/../../../.env');
        self::assertIsString($contents);

        $awsNames = array_filter(
            array_keys((new Dotenv())->parse($contents)),
            static fn (string $name): bool => str_starts_with($name, 'AWS_'),
        );

        self::assertSame([], array_values($awsNames), 'Put local AWS settings in .env.dev, which production does not load.');
    }
}
