# Testing

The `Client` accepts any Symfony `HttpClientInterface`. Inject a `MockHttpClient` to test your
integration without hitting the network.

```bash
composer require --dev symfony/http-client
```

## Asserting a request

```php
use PufferPost\Sdk\Client;
use PufferPost\Sdk\Email;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

$requests = [];
$http = new MockHttpClient(function (string $method, string $url, array $options) use (&$requests): MockResponse {
    $requests[] = ['method' => $method, 'url' => $url, 'body' => $options['body'] ?? null];

    return new MockResponse(json_encode(['id' => 'msg_1', 'status' => 'accepted']), ['http_code' => 202]);
});

$client = new Client('key_test_…', 'https://api.test', $http);

$result = $client->send(Email::inline('a@x.com', 'b@y.com', 'Hi', '<p>Hi</p>'));

// assert on $result->id / $result->status and the captured $requests
```

## Simulating errors

Return the error status you want to exercise; the SDK maps it to the matching exception:

```php
$http = new MockHttpClient(new MockResponse(
    json_encode(['error' => ['code' => 'recipient_suppressed', 'message' => 'Suppressed', 'request_id' => 'req_1']]),
    ['http_code' => 422],
));

$client = new Client('key_test_…', 'https://api.test', $http);

$this->expectException(\PufferPost\Sdk\Exception\ValidationException::class);
$client->send($email);
```

See [Error handling](error-handling.md) for the full status → exception mapping.
