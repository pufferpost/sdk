<?php

declare(strict_types=1);

namespace Mailer\Sdk;

/**
 * A transactional email to send through the template path of POST /v1/messages: a verified
 * `from` sender, a recipient, a template slug, and the JSON `data` that renders it.
 */
final readonly class Email
{
    /**
     * @param array<string, mixed> $data
     */
    public function __construct(
        public string $from,
        public string $to,
        public string $template,
        public array $data = [],
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromTemplate(string $from, string $to, string $template, array $data = []): self
    {
        return new self($from, $to, $template, $data);
    }

    /**
     * @return array{from: string, to: string, template: string, data: array<string, mixed>}
     */
    public function toArray(): array
    {
        return [
            'from' => $this->from,
            'to' => $this->to,
            'template' => $this->template,
            'data' => $this->data,
        ];
    }
}
