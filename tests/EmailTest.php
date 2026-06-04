<?php

declare(strict_types=1);

namespace Mailer\Sdk\Tests;

use Mailer\Sdk\Email;
use PHPUnit\Framework\TestCase;

final class EmailTest extends TestCase
{
    public function testToArrayMapsEveryField(): void
    {
        $email = new Email('a@x.com', 'b@y.com', 'welcome', ['k' => 'v']);

        self::assertSame(
            ['from' => 'a@x.com', 'to' => 'b@y.com', 'template' => 'welcome', 'data' => ['k' => 'v']],
            $email->toArray(),
        );
    }

    public function testFromTemplateDefaultsDataToEmpty(): void
    {
        $email = Email::fromTemplate('a@x.com', 'b@y.com', 'welcome');

        self::assertSame([], $email->data);
        self::assertSame('welcome', $email->template);
    }
}
