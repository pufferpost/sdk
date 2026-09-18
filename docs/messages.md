# Retrieving messages

Fetch a single message by its id with `Client::getMessage()`:

```php
use PufferPost\Sdk\Client;

$client = new Client('key_live_…');

$message = $client->getMessage('msg_…');

echo $message->status;     // accepted | queued | sent | delivered | bounced | complained | errored
echo $message->subject;    // rendered subject (null for a redacted/erased message)
```

## `Message` fields

| Field       | Type          | Notes                                          |
| ----------- | ------------- | ---------------------------------------------- |
| `id`        | `string`      | `msg_…`                                        |
| `status`    | `string`      | Latest delivery status                         |
| `to`        | `string`      | Primary recipient                              |
| `from`      | `string`      | Sender address                                 |
| `fromName`  | `?string`     | Display name the recipient saw, if any         |
| `subject`   | `?string`     | Rendered subject; `null` once erased           |
| `tags`      | `list<string>`| Tags recorded on the message                   |
| `createdAt` | `string`      | ISO-8601 timestamp                             |
| `updatedAt` | `string`      | ISO-8601 timestamp                             |

An unknown or out-of-workspace id raises an [`ApiException`](error-handling.md) with a 404 status.

---

Next: [Error handling](error-handling.md) · [Testing](testing.md)
