<?php

declare(strict_types=1);

namespace Mailer\Sdk\Exception;

/**
 * A network/transport failure before a response was received (DNS, TLS, timeout).
 */
final class TransportException extends MailerException
{
}
