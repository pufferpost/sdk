# mailer-php

Framework-agnostic PHP SDK for the EU-first transactional email API (ADR-0037). MIT-licensed.

## Install

```bash
composer require jeroenmoonen/mailer-php
```

## Send a templated email

```php
use Mailer\Sdk\Client;
use Mailer\Sdk\Email;

$client = new Client('key_live_…');

$result = $client->send(Email::fromTemplate(
    from: 'no-reply@acme.com',
    to: 'jane@example.com',
    template: 'welcome',
    data: ['name' => 'Jane'],
));

echo $result->id;      // msg_…
echo $result->status;  // accepted
```

Pass an idempotency key to make a retry safe:

```php
$client->send($email, idempotencyKey: 'order-1234-welcome');
```

## Retrieve a message

```php
$message = $client->getMessage('msg_…');
echo $message->status; // delivered
```

## Error handling

Every non-2xx response raises a typed exception carrying the stable error `code`, the HTTP
status, and the `request_id`:

```php
use Mailer\Sdk\Exception\ApiException;
use Mailer\Sdk\Exception\RateLimitException;
use Mailer\Sdk\Exception\ValidationException;

try {
    $client->send($email);
} catch (RateLimitException $e) {
    // back off and retry
} catch (ValidationException $e) {
    echo $e->errorCode;   // e.g. recipient_suppressed
} catch (ApiException $e) {
    error_log($e->getMessage().' ('.$e->requestId.')');
}
```

Network failures (DNS/TLS/timeout) raise `Mailer\Sdk\Exception\TransportException`.

## Framework integration

Symfony and Laravel users get a drop-in Mailer transport so `$mailer->send($email)` flows
through this API — see the companion `mailer-symfony` package.

## Testing

Inject a `Symfony\Component\HttpClient\MockHttpClient` to test without network calls:

```php
$client = new Client('key_test_…', 'https://api.mailer.eu', $mockHttpClient);
```
