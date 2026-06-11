<?php

declare(strict_types=1);

namespace PufferPost\Sdk;

/**
 * The outcome of one message in a batch send: accepted with its id, or rejected with a stable
 * error code + message. The index matches the position in the submitted batch.
 */
final readonly class BatchItemResult
{
    public function __construct(
        public int $index,
        public bool $accepted,
        public ?string $id,
        public ?string $errorCode,
        public ?string $errorMessage,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $error = \is_array($data['error'] ?? null) ? $data['error'] : [];

        return new self(
            \is_int($data['index'] ?? null) ? $data['index'] : 0,
            'accepted' === ($data['status'] ?? null),
            \is_string($data['id'] ?? null) ? $data['id'] : null,
            \is_string($error['code'] ?? null) ? $error['code'] : null,
            \is_string($error['message'] ?? null) ? $error['message'] : null,
        );
    }
}
