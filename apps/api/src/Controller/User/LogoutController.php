<?php

declare(strict_types=1);

namespace App\Controller\User;

use SocialBulletin\Core\Domain\Helper\Trace;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class LogoutController
{
    #[Trace('[api->req~logout-clears-session-cookie~1]')]
    #[Route('/api/logout', name: 'api_logout', methods: ['POST'])]
    #[Trace('[impl->req~logout-clears-session-cookie~1]')]
    public function __invoke(): JsonResponse
    {
        $response = new JsonResponse(null, Response::HTTP_NO_CONTENT);
        $response->headers->clearCookie(
            SessionCookie::NAME,
            '/',
            null,
            true,
            true,
            Cookie::SAMESITE_STRICT,
        );

        return $response;
    }
}
