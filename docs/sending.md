# Sending email

Every send goes through `Client::send()` and returns a `SendResult` (`id`, `status`). A send is
either **templated** (the API renders a stored template) or **inline** (you supply subject + HTML).
Provide one or the other — never both.

```php
use PufferPost\Sdk\Client;
use PufferPost\Sdk\Email;

$client = new Client('key_live_…');
```

## Templated send

Reference a template by its stable `tpl_…` id and pass the render variables as `data`:

```php
$client->send(Email::fromTemplateId(
    from: 'no-reply@acme.com',
    to: 'jane@example.com',
    templateId: 'tpl_welcome',
    data: ['name' => 'Jane', 'plan' => 'Pro'],
));
```

## Inline send (no template)

Deliver a subject and body as-is:

```php
$client->send(Email::inline(
    from: 'no-reply@acme.com',
    to: 'jane@example.com',
    subject: 'Your receipt',
    html: '<h1>Thanks!</h1>',
));
```

Pass `text` alongside `html` to send a plain-text alternative part, or on its own for a
text-only message:

```php
$client->send(new Email(
    from: 'no-reply@acme.com',
    to: 'jane@example.com',
    subject: 'Your receipt',
    html: '<h1>Thanks!</h1>',
    text: 'Thanks!',
));
```

## The full `Email`

Both factories are shortcuts over the `Email` constructor, which exposes every field. All are
optional except `from` and `to`:

```php
use PufferPost\Sdk\Attachment;
use PufferPost\Sdk\Email;

$email = new Email(
    from: 'no-reply@acme.com',
    to: 'jane@example.com',
    templateId: 'tpl_receipt',            // OR inline subject + html
    data: ['total' => '€19.00'],
    metadata: ['order_id' => 'o_9'],      // opaque key/values, echoed back on the message + webhooks
    replyTo: 'support@acme.com',
    cc: ['ops@acme.com'],
    unsubscribeGroup: 'receipts',         // subscription topic for one-click unsubscribe
    locale: 'nl',                         // recipient locale (i18n templates)
    timezone: 'Europe/Amsterdam',         // recipient timezone for date rendering
    subject: null,                        // inline content — omit when using a template
    html: null,
    text: null,                           // plain-text alternative, or the whole body on its own
    bcc: ['audit@acme.com'],
    headers: ['X-Order' => 'o_9'],        // allow-listed custom headers (X- names)
    attachments: [Attachment::fromContents('receipt.pdf', 'application/pdf', $pdfBytes)],
);

$client->send($email);
```

Only the fields you set appear in the request payload.

## Attachments

Build an `Attachment` from raw bytes (it base64-encodes for you), or from content you already
encoded:

```php
use PufferPost\Sdk\Attachment;

Attachment::fromContents('invoice.pdf', 'application/pdf', file_get_contents('/tmp/invoice.pdf'));
new Attachment('invoice.pdf', 'application/pdf', $alreadyBase64);
```

The API caps the number of attachments and the total message size; an oversized send is rejected
with a [`ValidationException`](error-handling.md).

## Idempotency

Pass an idempotency key so a retried send is not delivered twice. The same key replays the original
result; reusing it with a different payload is rejected:

```php
$client->send($email, idempotencyKey: 'order-1234-welcome');
```

## Display names

`from` and `to` each take a bare address or the usual form with a display name:

```php
Email::fromTemplateId(
    from: 'Acme Padel Club <no-reply@acme.com>',
    to: 'Jane Doe <jane@example.com>',
    templateId: 'tpl_welcome',
    data: ['name' => 'Jane'],
);
```

The address is what has to match a verified sender; the name is what recipients see. Without one,
the sender's own configured name is used. The name a message went out with comes back as
`fromName` on [`getMessage()`](messages.md).

---

Next: [Batch sending](batch.md) · [Retrieving messages](messages.md) · [Error handling](error-handling.md)
