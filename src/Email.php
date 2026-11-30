<?php

declare(strict_types=1);

namespace PufferPost\Sdk;

/**
 * A transactional email for POST /api/v1/messages. Send it one of two ways (never both): reference a
 * template by `templateId` (the stable `tpl_…` id) with `data` to render it, or provide inline
 * `subject` + `html` for a template-less send. Optional either way: `metadata` (opaque key/values
 * echoed back), `replyTo`, `cc`, `bcc`, custom `headers`, `attachments`, an `unsubscribeGroup`,
 * per-send `locale` / `timezone`, and `transactional`.
 *
 * Set `transactional` to mark a transactional send (a receipt, a password reset): an unsubscribe
 * does not block it and it carries no unsubscribe link. Bounces, spam complaints and manual
 * suppressions still block it, and it cannot be combined with an `unsubscribeGroup`.
 *
 * `from` and `to` each take a bare address (`jane@example.com`) or the usual form with a display
 * name (`Jane Doe <jane@example.com>`). A display name on `from` is the one recipients see; without
 * one the sender's configured name is used.
 */
final readonly class Email
{
    /**
     * @param array<string, mixed>  $data
     * @param array<string, string> $metadata
     * @param list<string>          $cc
     * @param list<string>          $bcc
     * @param array<string, string> $headers
     * @param list<Attachment>      $attachments
     */
    public function __construct(
        public string $from,
        public string $to,
        public ?string $templateId = null,
        public array $data = [],
        public array $metadata = [],
        public ?string $replyTo = null,
        public array $cc = [],
        public ?string $unsubscribeGroup = null,
        public ?string $locale = null,
        public ?string $timezone = null,
        public ?string $subject = null,
        public ?string $html = null,
        public ?string $text = null,
        public array $bcc = [],
        public array $headers = [],
        public array $attachments = [],
        public bool $transactional = false,
    ) {
    }

    /**
     * @param array<string, mixed>  $data
     * @param array<string, string> $metadata
     */
    public static function fromTemplateId(string $from, string $to, string $templateId, array $data = [], array $metadata = []): self
    {
        return new self($from, $to, $templateId, $data, $metadata);
    }

    /**
     * A template-less send: the API delivers `subject` + `html` verbatim (no rendering).
     */
    public static function inline(string $from, string $to, string $subject, string $html): self
    {
        return new self($from, $to, subject: $subject, html: $html);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $payload = ['from' => $this->from, 'to' => $this->to];
        if (null !== $this->templateId) {
            $payload['templateId'] = $this->templateId;
        }
        $payload['data'] = $this->data;
        $payload['metadata'] = $this->metadata;
        if (null !== $this->replyTo) {
            $payload['replyTo'] = $this->replyTo;
        }
        if ([] !== $this->cc) {
            $payload['cc'] = $this->cc;
        }
        if (null !== $this->unsubscribeGroup) {
            $payload['unsubscribeGroup'] = $this->unsubscribeGroup;
        }
        if ($this->transactional) {
            $payload['transactional'] = true;
        }
        if (null !== $this->locale) {
            $payload['locale'] = $this->locale;
        }
        if (null !== $this->timezone) {
            $payload['timezone'] = $this->timezone;
        }
        if (null !== $this->subject) {
            $payload['subject'] = $this->subject;
        }
        if (null !== $this->html) {
            $payload['html'] = $this->html;
        }
        if (null !== $this->text) {
            $payload['text'] = $this->text;
        }
        if ([] !== $this->bcc) {
            $payload['bcc'] = $this->bcc;
        }
        if ([] !== $this->headers) {
            $payload['headers'] = $this->headers;
        }
        if ([] !== $this->attachments) {
            $payload['attachments'] = array_map(static fn (Attachment $a): array => $a->toArray(), $this->attachments);
        }

        return $payload;
    }
}
