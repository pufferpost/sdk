<?php

declare(strict_types=1);

namespace PufferPost\Sdk\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use PufferPost\Sdk\Client;
use PufferPost\Sdk\Email;
use PufferPost\Sdk\Exception\ApiException;
use PufferPost\Sdk\Exception\AuthenticationException;
use PufferPost\Sdk\Exception\RateLimitException;
use PufferPost\Sdk\Exception\TransportException;
use PufferPost\Sdk\Exception\ValidationException;
use Symfony\Component\HttpClient\Exception\TransportException as SymfonyTransportException;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class ClientTest extends TestCase
{
    /** @var array{method: string, url: string, options: array<string, mixed>} */
    private array $captured;

    private function client(MockResponse $response): Client
    {
        $http = new MockHttpClient(function (string $method, string $url, array $options) use ($response): MockResponse {
            $this->captured = ['method' => $method, 'url' => $url, 'options' => $options];

            return $response;
        });

        return new Client('key_test_abc', 'https://api.test/', $http);
    }

    private function email(): Email
    {
        return Email::fromTemplateId('no-reply@acme.com', 'jane@example.com', 'tpl_welcome', ['name' => 'Jane']);
    }

    /**
     * @return list<string>
     */
    private function sentHeaders(): array
    {
        $headers = $this->captured['options']['headers'] ?? [];
        self::assertIsArray($headers);

        return array_values(array_map(strval(...), $headers));
    }

    public function testSendsTheClientVersionOnEveryRequest(): void
    {
        $client = $this->client(new MockResponse((string) json_encode(['id' => 'msg_1', 'status' => 'accepted']), ['http_code' => 202]));

        $client->send($this->email());

        self::assertContains('User-Agent: pufferpost-php/'.Client::VERSION, $this->sentHeaders());
        self::assertContains('X-Client-Version: '.Client::VERSION, $this->sentHeaders());
    }

    public function testPrependsAnIntegrationMarkerToTheUserAgentWhenGiven(): void
    {
        $http = new MockHttpClient(function (string $method, string $url, array $options): MockResponse {
            $this->captured = ['method' => $method, 'url' => $url, 'options' => $options];

            return new MockResponse((string) json_encode(['id' => 'm', 'status' => 'accepted']), ['http_code' => 202]);
        });
        $client = new Client('key_test_abc', 'https://api.test', $http, integration: 'pufferpost-symfony/9.9.9');

        $client->send($this->email());

        self::assertContains('User-Agent: pufferpost-symfony/9.9.9 pufferpost-php/'.Client::VERSION, $this->sentHeaders());
        self::assertContains('X-Client-Version: '.Client::VERSION, $this->sentHeaders());
    }

    public function testSendPostsTheTemplatePayloadWithAuth(): void
    {
        $client = $this->client(new MockResponse((string) json_encode(['id' => 'msg_1', 'status' => 'accepted']), ['http_code' => 202]));

        $result = $client->send($this->email());

        self::assertSame('msg_1', $result->id);
        self::assertSame('accepted', $result->status);
        self::assertSame('POST', $this->captured['method']);
        self::assertSame('https://api.test/api/v1/messages', $this->captured['url']);
        self::assertContains('Authorization: Bearer key_test_abc', $this->sentHeaders());

        $body = json_decode((string) $this->captured['options']['body'], true);
        self::assertSame(
            ['from' => 'no-reply@acme.com', 'to' => 'jane@example.com', 'templateId' => 'tpl_welcome', 'data' => ['name' => 'Jane'], 'metadata' => []],
            $body,
        );
    }

    public function testSendIncludesTheIdempotencyKeyWhenGiven(): void
    {
        $client = $this->client(new MockResponse((string) json_encode(['id' => 'msg_1', 'status' => 'accepted']), ['http_code' => 202]));

        $client->send($this->email(), 'order-1234');

        self::assertContains('Idempotency-Key: order-1234', $this->sentHeaders());
    }

    public function testSendOmitsTheIdempotencyKeyByDefault(): void
    {
        $client = $this->client(new MockResponse((string) json_encode(['id' => 'msg_1', 'status' => 'accepted']), ['http_code' => 202]));

        $client->send($this->email());

        foreach ($this->sentHeaders() as $header) {
            self::assertStringStartsNotWith('Idempotency-Key:', $header);
        }
    }

    public function testGetMessageParsesTheResponse(): void
    {
        $client = $this->client(new MockResponse((string) json_encode([
            'id' => 'msg_42',
            'status' => 'delivered',
            'to' => 'jane@example.com',
            'from' => 'no-reply@acme.com',
            'from_name' => 'Acme Receipts',
            'subject' => 'Welcome',
            'tags' => ['onboarding'],
            'created_at' => '2026-06-04T10:00:00+00:00',
            'updated_at' => '2026-06-04T10:05:00+00:00',
        ]), ['http_code' => 200]));

        $message = $client->getMessage('msg_42');

        self::assertSame('GET', $this->captured['method']);
        self::assertSame('https://api.test/api/v1/messages/msg_42', $this->captured['url']);
        self::assertSame('msg_42', $message->id);
        self::assertSame('delivered', $message->status);
        self::assertSame('Welcome', $message->subject);
        self::assertSame('no-reply@acme.com', $message->from);
        self::assertSame('Acme Receipts', $message->fromName);
        self::assertSame(['onboarding'], $message->tags);
    }

    #[DataProvider('errorStatuses')]
    public function testMapsErrorStatusesToExceptions(int $status, string $expectedClass): void
    {
        $client = $this->client(new MockResponse(
            (string) json_encode(['error' => ['code' => 'boom', 'message' => 'It broke.', 'request_id' => 'req_9']]),
            ['http_code' => $status],
        ));

        try {
            $client->send($this->email());
            self::fail('Expected an ApiException.');
        } catch (ApiException $e) {
            self::assertInstanceOf($expectedClass, $e);
            self::assertSame($status, $e->statusCode);
            self::assertSame('boom', $e->errorCode);
            self::assertSame('It broke.', $e->getMessage());
            self::assertSame('req_9', $e->requestId);
        }
    }

    /**
     * @return iterable<string, array{int, class-string}>
     */
    public static function errorStatuses(): iterable
    {
        yield 'unauthorized' => [401, AuthenticationException::class];
        yield 'validation' => [422, ValidationException::class];
        yield 'rate limited' => [429, RateLimitException::class];
        yield 'server error' => [500, ApiException::class];
    }

    public function testWrapsTransportFailures(): void
    {
        $http = new MockHttpClient(static function (): MockResponse {
            throw new SymfonyTransportException('connection reset');
        });
        $client = new Client('key_test_abc', 'https://api.test', $http);

        $this->expectException(TransportException::class);
        $client->send($this->email());
    }

    public function testSendBatchPostsAllMessagesAndParsesPerItemResults(): void
    {
        $client = $this->client(new MockResponse((string) json_encode(['data' => [
            ['index' => 0, 'status' => 'accepted', 'id' => 'msg_1'],
            ['index' => 1, 'status' => 'error', 'error' => ['code' => 'sender_not_available', 'message' => 'No active sender.']],
        ]]), ['http_code' => 200]));

        $result = $client->sendBatch([$this->email(), $this->email()]);

        self::assertSame('POST', $this->captured['method']);
        self::assertSame('https://api.test/api/v1/messages/batch', $this->captured['url']);
        self::assertCount(2, $result->results);

        $accepted = $result->results[0];
        self::assertTrue($accepted->accepted);
        self::assertSame('msg_1', $accepted->id);
        self::assertNull($accepted->errorCode);

        $rejected = $result->results[1];
        self::assertFalse($rejected->accepted);
        self::assertSame(1, $rejected->index);
        self::assertNull($rejected->id);
        self::assertSame('sender_not_available', $rejected->errorCode);
        self::assertSame('No active sender.', $rejected->errorMessage);
    }

    public function testSendBatchSendsAMessagesEnvelope(): void
    {
        $client = $this->client(new MockResponse((string) json_encode(['data' => []]), ['http_code' => 200]));

        $client->sendBatch([$this->email()]);

        $body = $this->captured['options']['body'] ?? null;
        self::assertIsString($body);
        $decoded = json_decode($body, true);
        self::assertIsArray($decoded);
        self::assertIsArray($decoded['messages']);
        self::assertCount(1, $decoded['messages']);
    }
}
