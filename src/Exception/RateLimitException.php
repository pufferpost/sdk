<?php

declare(strict_types=1);

namespace Mailer\Sdk\Exception;

/**
 * A request-rate or monthly-quota limit was hit (HTTP 429). Inspect the RateLimit-* response
 * headers (surfaced server-side) to decide when to retry.
 */
final class RateLimitException extends ApiException
{
}
