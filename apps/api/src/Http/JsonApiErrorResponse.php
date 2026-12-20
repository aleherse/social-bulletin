<?php

declare(strict_types=1);

namespace App\Http;

use SocialBulletin\Core\Domain\Helper\Trace;
use Symfony\Component\HttpFoundation\JsonResponse;

/**
 * Builds a JSON:API error document (https://jsonapi.org/format/#error-objects).
 */
final class JsonApiErrorResponse
{
    /**
     * @param array<string, string> $fieldErrors request field => detail, each reported with a source pointer
     */
    #[Trace('[impl->req~errors-are-json-api-documents~1]')]
    public static function create(int $status, string $title, array $fieldErrors = []): JsonResponse
    {
        $errors = [];

        if ([] === $fieldErrors) {
            $errors[] = [
                'status' => (string) $status,
                'title' => $title,
            ];
        }

        foreach ($fieldErrors as $field => $detail) {
            $errors[] = [
                'status' => (string) $status,
                'title' => $title,
                'detail' => $detail,
                'source' => [
                    'pointer' => '/'.$field,
                ],
            ];
        }

        return new JsonResponse([
            'errors' => $errors,
        ], $status, [
            'Content-Type' => JsonApi::CONTENT_TYPE,
        ]);
    }
}
