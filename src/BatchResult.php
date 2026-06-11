<?php

declare(strict_types=1);

namespace PufferPost\Sdk;

/**
 * The result of a batch send (ADR-0031): one {@see BatchItemResult} per submitted message, in
 * order. A batch succeeds as a whole even when individual items are rejected.
 */
final readonly class BatchResult
{
    /**
     * @param list<BatchItemResult> $results
     */
    public function __construct(
        public array $results,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $items = \is_array($data['data'] ?? null) ? $data['data'] : [];

        $results = [];
        foreach ($items as $item) {
            if (\is_array($item)) {
                $results[] = BatchItemResult::fromArray($item);
            }
        }

        return new self($results);
    }
}
