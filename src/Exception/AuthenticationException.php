<?php

declare(strict_types=1);

namespace PufferPost\Sdk\Exception;

/**
 * The API key was missing, invalid, or revoked (HTTP 401).
 */
final class AuthenticationException extends ApiException
{
}
