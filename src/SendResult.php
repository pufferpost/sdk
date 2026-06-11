<?php

declare(strict_types=1);

namespace PufferPost\Sdk;

/**
 * The result of an accepted send: the new message id and its initial status (`accepted`).
 */
final readonly class SendResult
{
    public function __construct(
        public string $id,
        public string $status,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            \is_string($data['id'] ?? null) ? $data['id'] : '',
            \is_string($data['status'] ?? null) ? $data['status'] : '',
        );
    }
}
