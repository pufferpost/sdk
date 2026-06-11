<?php

declare(strict_types=1);

namespace PufferPost\Sdk\Exception;

/**
 * The request was well-formed but rejected by validation or a business rule (HTTP 422).
 */
final class ValidationException extends ApiException
{
}
