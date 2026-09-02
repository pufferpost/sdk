# Error handling

Every non-2xx response raises a typed exception. Network failures (DNS, TLS, timeout) raise a
`TransportException`. All exceptions extend `PufferPost\Sdk\Exception\MailerException`, so a single
`catch` can wrap any SDK call.

## Exception tree

```
MailerException            (base; extends \RuntimeException)
├── TransportException     network failure — the request never got a response
└── ApiException           the API returned an error status
    ├── AuthenticationException   401 — bad or missing API key
    ├── ValidationException       422 — the request was rejected (e.g. recipient_suppressed)
    └── RateLimitException        429 — rate limit or quota exceeded
```

Any other error status (403, 404, 5xx, …) raises the base `ApiException`.

## `ApiException` fields

| Property     | Type      | Notes                                              |
| ------------ | --------- | -------------------------------------------------- |
| `statusCode` | `int`     | HTTP status                                        |
| `errorCode`  | `string`  | Stable machine code from the error envelope        |
| `requestId`  | `?string` | Correlate with server logs / support               |
| `getMessage()` | `string`| Human-readable message                             |

## Handling errors

Catch the specific cases you act on, then a catch-all:

```php
use PufferPost\Sdk\Exception\ApiException;
use PufferPost\Sdk\Exception\AuthenticationException;
use PufferPost\Sdk\Exception\RateLimitException;
use PufferPost\Sdk\Exception\TransportException;
use PufferPost\Sdk\Exception\ValidationException;

try {
    $client->send($email);
} catch (AuthenticationException $e) {
    // rotate/refresh the API key — do not retry as-is
} catch (RateLimitException $e) {
    // back off and retry later
} catch (ValidationException $e) {
    match ($e->errorCode) {
        'recipient_suppressed' => /* recipient opted out or hard-bounced */ null,
        'quota_exceeded'       => /* upgrade plan */ null,
        default                => throw $e,
    };
} catch (ApiException $e) {
    error_log("API {$e->statusCode} {$e->errorCode} ({$e->requestId}): {$e->getMessage()}");
} catch (TransportException $e) {
    // could not reach the API at all — safe to retry
}
```

---

Next: [Testing](testing.md)
