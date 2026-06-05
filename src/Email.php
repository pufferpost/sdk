<?php

declare(strict_types=1);

namespace Mailer\Sdk;

/**
 * A transactional email to send through the template path of POST /v1/messages: a verified
 * `from` sender, a recipient, a template slug, the JSON `data` that renders it, and optional
 * `metadata` — opaque key/values echoed back on the message + its webhook events.
 */
final readonly class Email
{
    /**
     * @param array<string, mixed>  $data
     * @param array<string, string> $metadata
     */
    public function __construct(
        public string $from,
        public string $to,
        public string $template,
        public array $data = [],
        public array $metadata = [],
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
     * @return array{from: string, to: string, template: string, data: array<string, mixed>, metadata: array<string, string>}
     */
    public function toArray(): array
    {
        return [
            'from' => $this->from,
            'to' => $this->to,
            'template' => $this->template,
            'data' => $this->data,
            'metadata' => $this->metadata,
        ];
    }
}
