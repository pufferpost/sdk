# Batch sending

Send up to 100 messages in one call with `Client::sendBatch()`. The batch succeeds as a whole even
when individual items are rejected — each item carries its own outcome, in submission order.

Batch takes no idempotency key: the endpoint does not accept one, so a retried batch re-accepts
every message in it. Where a duplicate would matter, send those messages with `send()` and a key
each.

```php
use PufferPost\Sdk\Client;
use PufferPost\Sdk\Email;

$client = new Client('key_live_…');

$result = $client->sendBatch([
    Email::fromTemplateId('no-reply@acme.com', 'jane@example.com', 'tpl_welcome', ['name' => 'Jane']),
    Email::fromTemplateId('no-reply@acme.com', 'bob@example.com', 'tpl_welcome', ['name' => 'Bob']),
]);
```

## Reading the result

`sendBatch()` returns a `BatchResult` whose `results` is a list of `BatchItemResult`:

```php
foreach ($result->results as $item) {
    if ($item->accepted) {
        echo "#{$item->index} accepted as {$item->id}\n";
    } else {
        echo "#{$item->index} rejected: {$item->errorCode} — {$item->errorMessage}\n";
    }
}
```

`BatchItemResult` fields:

| Field          | Type       | Notes                                             |
| -------------- | ---------- | ------------------------------------------------- |
| `index`        | `int`      | Position in the submitted batch                   |
| `accepted`     | `bool`     | Whether this message was accepted                 |
| `id`           | `?string`  | Message id when accepted                          |
| `errorCode`    | `?string`  | Stable error code when rejected                   |
| `errorMessage` | `?string`  | Human-readable reason when rejected               |

A transport failure or an authentication/quota error for the whole call still raises an
[exception](error-handling.md); per-item rejections do not.

---

Next: [Retrieving messages](messages.md) · [Error handling](error-handling.md)
