<?php

declare(strict_types=1);

namespace App\Tests\Behat;

use Behat\Behat\Context\Context;
use Behat\Hook\AfterScenario;
use Behat\Step\Given;

final class OriginContext implements Context
{
    private const ENVIRONMENT_VARIABLE = 'ORIGIN_VERIFY_SECRET';

    public function __construct(
        private readonly ApiClient $apiClient,
    ) {
    }

    #[Given('the API requires the origin secret :secret')]
    public function theApiRequiresTheOriginSecret(string $secret): void
    {
        $_SERVER[self::ENVIRONMENT_VARIABLE] = $secret;
    }

    #[Given('the request carries the origin secret :secret')]
    public function theRequestCarriesTheOriginSecret(string $secret): void
    {
        $this->apiClient->setHeader('X-Origin-Verify', $secret);
    }

    #[AfterScenario]
    public function forgetTheOriginSecret(): void
    {
        unset($_SERVER[self::ENVIRONMENT_VARIABLE]);
    }
}
