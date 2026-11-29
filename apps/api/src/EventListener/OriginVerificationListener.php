<?php

declare(strict_types=1);

namespace App\EventListener;

use App\Http\JsonApiErrorResponse;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Refuses requests that did not come through CloudFront (ADR-0016): the Function URL is public,
 * so CloudFront adds a shared secret that only it and this application know. Unset, as in
 * development, nothing is checked.
 */
#[AsEventListener(event: KernelEvents::REQUEST, priority: 255)]
final readonly class OriginVerificationListener
{
    public const HEADER = 'X-Origin-Verify';

    public function __construct(
        #[Autowire('%env(default::ORIGIN_VERIFY_SECRET)%')]
        private ?string $secret,
    ) {
    }

    public function __invoke(RequestEvent $event): void
    {
        if (null === $this->secret || '' === $this->secret) {
            return;
        }

        $given = $event->getRequest()
            ->headers->get(self::HEADER, '');

        if (! hash_equals($this->secret, (string) $given)) {
            $event->setResponse(JsonApiErrorResponse::create(403, 'Forbidden'));
        }
    }
}
