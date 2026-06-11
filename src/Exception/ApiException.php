<?php

declare(strict_types=1);

namespace PufferPost\Sdk\Exception;

/**
 * A structured error returned by the API. Carries the stable error `code`, the HTTP status,
 * and the `request_id` (when present) so failures can be correlated with server logs. Specific
 * statuses are mapped to the dedicated subclasses below.
 */
class ApiException extends MailerException
{
    public function __construct(
        public readonly int $statusCode,
        public readonly string $errorCode,
        string $message,
        public readonly ?string $requestId = null,
    ) {
        parent::__construct($message);
    }

    /**
     * @param array<string, mixed> $body the decoded `{error: {...}}` envelope
     */
    public static function fromResponse(int $statusCode, array $body): self
    {
        $error = \is_array($body['error'] ?? null) ? $body['error'] : [];
        $code = \is_string($error['code'] ?? null) ? $error['code'] : 'error';
        $message = \is_string($error['message'] ?? null) ? $error['message'] : 'The request failed.';
        $requestId = \is_string($error['request_id'] ?? null) ? $error['request_id'] : null;

        return match ($statusCode) {
            401 => new AuthenticationException($statusCode, $code, $message, $requestId),
            422 => new ValidationException($statusCode, $code, $message, $requestId),
            429 => new RateLimitException($statusCode, $code, $message, $requestId),
            default => new self($statusCode, $code, $message, $requestId),
        };
    }
}
