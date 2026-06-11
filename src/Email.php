<?php

declare(strict_types=1);

namespace PufferPost\Sdk;

/**
 * A transactional email for POST /v1/messages. Reference the template by `templateId` (the stable
 * `tpl_…` id) or `template` (the slug); `data` renders it. Optional: `metadata` (opaque key/values
 * echoed back), `replyTo`, `cc`, an `unsubscribeGroup`, and per-send `locale` / `timezone`.
 */
final readonly class Email
{
    /**
     * @param array<string, mixed>  $data
     * @param array<string, string> $metadata
     * @param list<string>          $cc
     */
    public function __construct(
        public string $from,
        public string $to,
        public ?string $template = null,
        public array $data = [],
        public array $metadata = [],
        public ?string $templateId = null,
        public ?string $replyTo = null,
        public array $cc = [],
        public ?string $unsubscribeGroup = null,
        public ?string $locale = null,
        public ?string $timezone = null,
    ) {
    }

    /**
     * @param array<string, mixed>  $data
     * @param array<string, string> $metadata
     */
    public static function fromTemplate(string $from, string $to, string $template, array $data = [], array $metadata = []): self
    {
        return new self($from, $to, $template, $data, $metadata);
    }

    /**
     * @param array<string, mixed>  $data
     * @param array<string, string> $metadata
     */
    public static function fromTemplateId(string $from, string $to, string $templateId, array $data = [], array $metadata = []): self
    {
        return new self($from, $to, null, $data, $metadata, $templateId);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $payload = ['from' => $this->from, 'to' => $this->to];
        if (null !== $this->template) {
            $payload['template'] = $this->template;
        }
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
        if (null !== $this->locale) {
            $payload['locale'] = $this->locale;
        }
        if (null !== $this->timezone) {
            $payload['timezone'] = $this->timezone;
        }

        return $payload;
    }
}
