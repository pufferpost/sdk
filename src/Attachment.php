<?php

declare(strict_types=1);

namespace PufferPost\Sdk;

/**
 * One inline attachment on a send (ADR-0005). `content` is standard base64; the API caps the
 * combined size of a message's attachments. Build from raw bytes with {@see self::fromContents()},
 * or pass already-encoded base64 to the constructor.
 */
final readonly class Attachment
{
    public function __construct(
        public string $filename,
        public string $contentType,
        public string $content,
    ) {
    }

    public static function fromContents(string $filename, string $contentType, string $contents): self
    {
        return new self($filename, $contentType, base64_encode($contents));
    }

    /**
     * @return array{filename: string, contentType: string, content: string}
     */
    public function toArray(): array
    {
        return ['filename' => $this->filename, 'contentType' => $this->contentType, 'content' => $this->content];
    }
}
