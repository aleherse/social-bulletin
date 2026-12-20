<?php

declare(strict_types=1);

namespace App\Tests\Integration\Realtime;

use App\Messenger\CommandBus;
use App\Realtime\PublishFailed;
use App\Tests\Integration\IntegrationTestCase;
use App\Tests\Support\RecordingHttpClient;
use App\Tests\Support\RecordingLogger;
use Doctrine\DBAL\Connection;
use Psr\Log\LogLevel;
use SocialBulletin\Core\Application\Movement\Command\CreateMovementCommand;
use SocialBulletin\Core\Application\Movement\Command\SubmitMovementCommand;
use SocialBulletin\Core\Application\Movement\Command\UpdateMovementCommand;
use SocialBulletin\Core\Domain\Helper\Trace;
use SocialBulletin\Core\Domain\User\UserId;

final class MovementNotificationsTest extends IntegrationTestCase
{
    private UserId $authorId;

    private RecordingHttpClient $http;

    protected function setUp(): void
    {
        parent::setUp();

        $this->authorId = $this->signIn('author@example.com');
        $this->http = self::service(RecordingHttpClient::class);
    }

    #[Trace('[itest->req~create-notifies-author~1]')]
    public function testCreatingAMovementTellsItsAuthorsChannel(): void
    {
        $command = CreateMovementCommand::fromPayload($this->payload(), (string) $this->authorId);

        self::service(CommandBus::class)->dispatch($command);

        $this->assertPublished('created', (string) $command->id);
    }

    #[Trace('[itest->req~edit-notifies-author~1]')]
    public function testUpdatingAMovementTellsItsAuthorsChannel(): void
    {
        $command = CreateMovementCommand::fromPayload($this->payload(), (string) $this->authorId);
        self::service(CommandBus::class)->dispatch($command);

        self::service(CommandBus::class)->dispatch(
            UpdateMovementCommand::fromPayload([
                'title' => 'Save All the Bees',
            ], (string) $this->authorId, (string) $command->id),
        );

        $this->assertPublished('updated', (string) $command->id, at: 1);
    }

    #[Trace('[itest->req~submit-notifies-author~1]')]
    public function testSubmittingAMovementTellsItsAuthorsChannel(): void
    {
        $command = CreateMovementCommand::fromPayload($this->payload(), (string) $this->authorId);
        self::service(CommandBus::class)->dispatch($command);

        self::service(CommandBus::class)->dispatch(
            new SubmitMovementCommand((string) $command->id, (string) $this->authorId),
        );

        $this->assertPublished('submitted', (string) $command->id, at: 1);
    }

    public function testTheSignatureCoversThePathTheRequestIsSentTo(): void
    {
        self::service(CommandBus::class)->dispatch(
            CreateMovementCommand::fromPayload($this->payload(), (string) $this->authorId),
        );

        $request = $this->http->requests()[0];
        $headers = [];
        foreach ($request['headers'] as $line) {
            [$name, $value] = explode(': ', $line, 2);
            $headers[strtolower($name)] = $value;
        }
        if (1 !== preg_match('#Credential=\w+/(\d{8})/([\w-]+)/(\w+)/aws4_request, SignedHeaders=([\w;-]+), Signature=(\w+)#', $headers['authorization'], $parts)) {
            self::fail('The publish request carries no SigV4 Authorization header.');
        }
        [, $day, $region, $service, $signedHeaders, $signature] = $parts;

        $canonicalHeaders = '';
        foreach (explode(';', $signedHeaders) as $name) {
            $canonicalHeaders .= $name.':'.$headers[$name]."\n";
        }
        $canonicalRequest = implode("\n", [
            'POST',
            parse_url($request['url'], \PHP_URL_PATH),
            '',
            $canonicalHeaders,
            $signedHeaders,
            hash('sha256', $request['body']),
        ]);
        $stringToSign = implode("\n", [
            'AWS4-HMAC-SHA256',
            $headers['x-amz-date'],
            sprintf('%s/%s/%s/aws4_request', $day, $region, $service),
            hash('sha256', $canonicalRequest),
        ]);
        $key = hash_hmac('sha256', 'aws4_request', hash_hmac('sha256', $service, hash_hmac('sha256', $region, hash_hmac('sha256', $day, 'AWS4'.$_SERVER['AWS_SECRET_ACCESS_KEY'], true), true), true), true);

        self::assertSame(hash_hmac('sha256', $stringToSign, $key), $signature);
    }

    #[Trace('[itest->req~failed-publish-logged~1]')]
    public function testARejectedPublishIsLoggedWithWhatAppSyncAnswered(): void
    {
        $this->http->respondWith(400, '{"errors":[{"errorType":"BadRequestException","message":"channel is not valid"}]}');

        self::service(CommandBus::class)->dispatch(
            CreateMovementCommand::fromPayload($this->payload(), (string) $this->authorId),
        );

        $failure = $this->loggedFailure();
        self::assertSame('/users/'.$this->authorId.'/movements', $failure['context']['channel']);
        self::assertInstanceOf(PublishFailed::class, $failure['context']['exception']);
        self::assertMatchesRegularExpression('/400.*channel is not valid/s', $failure['context']['exception']->getMessage());
    }

    #[Trace('[itest->req~failed-publish-keeps-change~1]')]
    public function testAFailedPublishLeavesTheSubmissionInPlace(): void
    {
        $command = CreateMovementCommand::fromPayload($this->payload(), (string) $this->authorId);
        self::service(CommandBus::class)->dispatch($command);
        $this->http->respondWith(503, 'Service Unavailable');

        self::service(CommandBus::class)->dispatch(
            new SubmitMovementCommand((string) $command->id, (string) $this->authorId),
        );

        $this->loggedFailure();
        self::assertSame('proposed', $this->statusOf((string) $command->id));
    }

    public function testThePublishRequestIsSignedForAppSync(): void
    {
        self::service(CommandBus::class)->dispatch(
            CreateMovementCommand::fromPayload($this->payload(), (string) $this->authorId),
        );

        $headers = implode("\n", $this->http->requests()[0]['headers']);
        self::assertStringContainsString('Authorization: AWS4-HMAC-SHA256 Credential=', $headers);
        self::assertStringContainsString('/appsync/aws4_request', $headers);
        self::assertStringContainsString('X-Amz-Date: ', $headers);
    }

    private function assertPublished(string $change, string $movementId, int $at = 0): void
    {
        $request = $this->http->requests()[$at] ?? self::fail('Nothing was published.');

        self::assertSame('POST', $request['method']);
        self::assertSame('http://realtime.test/event', $request['url']);

        $body = json_decode($request['body'], true, flags: \JSON_THROW_ON_ERROR);
        self::assertSame('/users/'.$this->authorId.'/movements', $body['channel']);
        self::assertCount(1, $body['events']);
        self::assertSame(
            [
                'change' => $change,
                'movementId' => $movementId,
            ],
            json_decode($body['events'][0], true, flags: \JSON_THROW_ON_ERROR),
        );
    }

    /**
     * @return array{level: mixed, message: string, context: array<mixed>}
     */
    private function loggedFailure(): array
    {
        foreach (self::service(RecordingLogger::class)->records() as $record) {
            if (LogLevel::ERROR === $record['level'] && 'The realtime notification was not published.' === $record['message']) {
                return $record;
            }
        }

        self::fail('The failed publish was not logged.');
    }

    private function statusOf(string $movementId): string
    {
        return (string) self::service(Connection::class)->fetchOne(
            'SELECT status FROM bulletin.movements WHERE id = :id',
            [
                'id' => $movementId,
            ],
        );
    }

    /**
     * @return array<string, string>
     */
    private function payload(): array
    {
        return [
            'title' => 'Community Gardens for Everyone',
            'description' => "## Why\nGardens for all.",
            'category' => 'cooperative',
            'area' => 'municipality',
            'location' => 'Málaga',
        ];
    }
}
