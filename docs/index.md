# PufferPost PHP SDK

A framework-agnostic PHP client for the PufferPost transactional email API (ADR-0037). MIT-licensed.

- **Send** single or batch messages — templated (rendered server-side) or inline.
- **Retrieve** a message by id.
- **Typed errors** — every non-2xx maps to a dedicated exception.

Using Symfony or Laravel? Prefer the drop-in Mailer transport in the companion
[`pufferpost/symfony-mailer`](../../mailer-symfony/docs/index.md) package, which wraps this SDK.

## Install

```bash
composer require pufferpost/sdk
```

Requires PHP 8.2+.

## Quick start

```php
use PufferPost\Sdk\Client;
use PufferPost\Sdk\Email;

$client = new Client('key_live_…');

$result = $client->send(Email::inline(
    from: 'no-reply@acme.com',
    to: 'jane@example.com',
    subject: 'Welcome',
    html: '<h1>Hi Jane</h1>',
));

echo $result->id;      // msg_…
echo $result->status;  // accepted
```

### Configure the client

```php
new Client(
    apiKey: 'key_live_…',
    baseUrl: 'https://api.mailer.eu',   // default; override for your region/host
    httpClient: null,                   // inject a Symfony HttpClient (e.g. MockHttpClient) for tests
);
```

The API key is sent as `Authorization: Bearer …` on every request. Use a `key_test_…` key against
test mode and a `key_live_…` key in production.

Every request also carries the SDK version — `User-Agent: pufferpost-php/<version>` and
`X-Client-Version: <version>` (from `Client::VERSION`) — so the API can see which client made the
call. Pass `integration: 'name/version'` to the constructor to prepend a wrapping integration ahead
of the SDK in the User-Agent. The Symfony transport does exactly this, so a request sent through it
reads `User-Agent: pufferpost-symfony/<version> pufferpost-php/<version>`.

## Guides

- [Sending email](sending.md) — templated, inline, attachments, cc/bcc, idempotency, i18n
- [Batch sending](batch.md) — up to 100 messages per call
- [Retrieving messages](messages.md)
- [Error handling](error-handling.md)
- [Testing](testing.md)
