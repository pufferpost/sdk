<?php

declare(strict_types=1);

namespace PufferPost\Sdk;

use PufferPost\Sdk\Exception\ApiException;
use PufferPost\Sdk\Exception\TransportException;
use Symfony\Component\HttpClient\HttpClient;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * A typed client for the transactional email API (ADR-0037). Bearer-authenticated; every error
 * status is mapped to a dedicated {@see ApiException} subclass, and network failures to a
 * {@see TransportException}. Inject any PSR-friendly Symfony HttpClient (e.g. MockHttpClient in
 * tests); one is created by default.
 */
final class Client
{
    /**
     * This SDK's version, sent on every request (User-Agent + X-Client-Version) so the API can see
     * which client made the call. Keep in step with the Composer package tag.
     */
    public const VERSION = '0.1.0';

    /** The API endpoint used when none is configured; also the fallback for wrapping integrations. */
    public const DEFAULT_BASE_URL = 'https://api.mailer.eu';

    private readonly HttpClientInterface $httpClient;
    private readonly string $baseUrl;
    private readonly string $userAgent;

    /**
     * @param ?string $integration a wrapping integration's `name/version` (e.g. the Symfony
     *                             transport), prepended to the User-Agent ahead of this SDK
     */
    public function __construct(
        private readonly string $apiKey,
        string $baseUrl = self::DEFAULT_BASE_URL,
        ?HttpClientInterface $httpClient = null,
        ?string $integration = null,
    ) {
        $this->baseUrl = rtrim($baseUrl, '/');
        $this->httpClient = $httpClient ?? HttpClient::create();
        $sdk = 'pufferpost-php/'.self::VERSION;
        $this->userAgent = null !== $integration ? $integration.' '.$sdk : $sdk;
    }

    public function send(Email $email, ?string $idempotencyKey = null): SendResult
    {
        $headers = ['Content-Type' => 'application/json'];
        if (null !== $idempotencyKey) {
            $headers['Idempotency-Key'] = $idempotencyKey;
        }

        return SendResult::fromArray($this->request('POST', '/v1/messages', $headers, $email->toArray()));
    }

    /**
     * Send up to 100 messages in one call (ADR-0031). Each is accepted or rejected independently;
     * the returned {@see BatchResult} carries a per-item outcome.
     *
     * @param list<Email> $emails
     */
    public function sendBatch(array $emails): BatchResult
    {
        $messages = array_map(static fn (Email $email): array => $email->toArray(), $emails);

        return BatchResult::fromArray($this->request('POST', '/v1/messages/batch', ['Content-Type' => 'application/json'], ['messages' => $messages]));
    }

    public function getMessage(string $id): Message
    {
        return Message::fromArray($this->request('GET', '/v1/messages/'.rawurlencode($id), [], null));
    }

    /**
     * @param array<string, string>     $headers
     * @param array<string, mixed>|null $body
     *
     * @return array<string, mixed>
     */
    private function request(string $method, string $path, array $headers, ?array $body): array
    {
        $options = ['headers' => $headers + [
            'Authorization' => 'Bearer '.$this->apiKey,
            'User-Agent' => $this->userAgent,
            'X-Client-Version' => self::VERSION,
        ]];
        if (null !== $body) {
            $options['body'] = json_encode($body, \JSON_THROW_ON_ERROR);
        }

        try {
            $response = $this->httpClient->request($method, $this->baseUrl.$path, $options);
            $status = $response->getStatusCode();
            $content = $response->getContent(false);
        } catch (TransportExceptionInterface $e) {
            throw new TransportException('Failed to reach the mailer API: '.$e->getMessage(), 0, $e);
        }

        $decoded = json_decode($content, true);
        $decoded = \is_array($decoded) ? $decoded : [];

        if ($status >= 200 && $status < 300) {
            return $decoded;
        }

        throw ApiException::fromResponse($status, $decoded);
    }
}
