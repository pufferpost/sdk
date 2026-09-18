<?php

declare(strict_types=1);

namespace PufferPost\Sdk;

/**
 * A message as returned by GET /api/v1/messages/{id}. Mirrors the API's stable field names.
 */
final readonly class Message
{
    /**
     * @param list<string> $tags
     */
    public function __construct(
        public string $id,
        public string $status,
        public string $to,
        public string $from,
        public ?string $subject,
        public array $tags,
        public string $createdAt,
        public string $updatedAt,
        /** The display name the message was sent under, when it carried one. */
        public ?string $fromName = null,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $tags = [];
        if (\is_array($data['tags'] ?? null)) {
            foreach ($data['tags'] as $tag) {
                if (\is_string($tag)) {
                    $tags[] = $tag;
                }
            }
        }

        return new self(
            self::string($data, 'id'),
            self::string($data, 'status'),
            self::string($data, 'to'),
            self::string($data, 'from'),
            \is_string($data['subject'] ?? null) ? $data['subject'] : null,
            $tags,
            self::string($data, 'created_at'),
            self::string($data, 'updated_at'),
            \is_string($data['from_name'] ?? null) ? $data['from_name'] : null,
        );
    }

    /**
     * @param array<string, mixed> $data
     */
    private static function string(array $data, string $key): string
    {
        return \is_string($data[$key] ?? null) ? $data[$key] : '';
    }
}
