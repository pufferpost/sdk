<?php

declare(strict_types=1);

namespace PufferPost\Sdk\Exception;

/**
 * A network/transport failure before a response was received (DNS, TLS, timeout).
 */
final class TransportException extends MailerException
{
}
