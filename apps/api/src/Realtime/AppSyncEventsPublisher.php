<?php

declare(strict_types=1);

namespace App\Realtime;

use AsyncAws\Core\Configuration;
use AsyncAws\Core\Credentials\ChainProvider;
use AsyncAws\Core\Credentials\CredentialProvider;
use AsyncAws\Core\Request;
use AsyncAws\Core\RequestContext;
use AsyncAws\Core\Signer\SignerV4;
use AsyncAws\Core\Stream\StringStream;
use Psr\Log\LoggerInterface;
use SocialBulletin\Core\Application\Helper\Notification;
use SocialBulletin\Core\Application\Helper\NotificationPublisher;
use SocialBulletin\Core\Domain\Helper\Trace;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Publishes to the AppSync Events HTTP endpoint (ADR-0025), signed with IAM SigV4.
 *
 * The local realtime container serves the same endpoint and ignores the signature,
 * so every environment takes this one code path.
 *
 * A notification is only a hint to refetch, published after the write is stored (ADR-0025),
 * so a failed publish is logged and never fails the request that made the change.
 */
final readonly class AppSyncEventsPublisher implements NotificationPublisher
{
    private const LONGEST_ANSWER = 1500;

    private CredentialProvider $credentials;

    private SignerV4 $signer;

    public function __construct(
        private HttpClientInterface $httpClient,
        private LoggerInterface $logger,
        #[Autowire('%env(REALTIME_PUBLISH_URL)%')]
        private string $publishUrl,
        #[Autowire('%env(AWS_REGION)%')]
        string $region,
    ) {
        $this->credentials = ChainProvider::createDefaultChain($httpClient);
        $this->signer = new SignerV4('appsync', $region);
    }

    #[Trace('[impl->req~failed-publish-keeps-change~1]')]
    #[Trace('[impl->req~failed-publish-logged~1]')]
    public function publish(Notification ...$notifications): void
    {
        foreach ($notifications as $notification) {
            try {
                $this->send($notification);
            } catch (PublishFailed|ExceptionInterface $exception) {
                $this->logger->error('The realtime notification was not published.', [
                    'channel' => $notification->channel(),
                    'exception' => $exception,
                ]);
            }
        }
    }

    private function send(Notification $notification): void
    {
        $body = json_encode([
            'channel' => $notification->channel(),
            'events' => [json_encode($notification->payload(), \JSON_THROW_ON_ERROR)],
        ], \JSON_THROW_ON_ERROR);

        $request = new Request('POST', '/', [], [
            'Content-Type' => 'application/json',
        ], StringStream::create($body));
        // The endpoint's path, not the constructor's, is the one that gets signed.
        $request->setEndpoint($this->publishUrl);

        $credentials = $this->credentials->getCredentials(Configuration::create([]))
            ?? throw new PublishFailed('No AWS credentials are available to sign the realtime publish.');
        $this->signer->sign($request, $credentials, new RequestContext());

        $response = $this->httpClient->request('POST', $this->publishUrl, [
            'headers' => $request->getHeaders(),
            'body' => $body,
        ]);

        if ($response->getStatusCode() >= 300) {
            throw new PublishFailed(sprintf(
                'AppSync Events answered %d for "%s": %s',
                $response->getStatusCode(),
                $notification->channel(),
                mb_substr($response->getContent(false), 0, self::LONGEST_ANSWER),
            ));
        }

        $result = $response->toArray();

        if ([] !== ($result['failed'] ?? [])) {
            throw new PublishFailed(sprintf('AppSync Events rejected the notification for "%s".', $notification->channel()));
        }
    }
}
