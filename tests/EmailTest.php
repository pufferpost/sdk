<?php

declare(strict_types=1);

namespace PufferPost\Sdk\Tests;

use PHPUnit\Framework\TestCase;
use PufferPost\Sdk\Email;

final class EmailTest extends TestCase
{
    public function testToArrayMapsEveryField(): void
    {
        $email = new Email('a@x.com', 'b@y.com', 'tpl_123', ['k' => 'v'], ['order_id' => 'o_9']);

        self::assertSame(
            ['from' => 'a@x.com', 'to' => 'b@y.com', 'templateId' => 'tpl_123', 'data' => ['k' => 'v'], 'metadata' => ['order_id' => 'o_9']],
            $email->toArray(),
        );
    }

    public function testFromTemplateIdDefaultsDataAndMetadataToEmpty(): void
    {
        $email = Email::fromTemplateId('a@x.com', 'b@y.com', 'tpl_123');

        self::assertSame([], $email->data);
        self::assertSame([], $email->metadata);
        self::assertSame('tpl_123', $email->templateId);
    }

    public function testSendsByTemplateId(): void
    {
        $email = Email::fromTemplateId('a@x.com', 'b@y.com', 'tpl_123', ['k' => 'v']);

        self::assertSame(
            ['from' => 'a@x.com', 'to' => 'b@y.com', 'templateId' => 'tpl_123', 'data' => ['k' => 'v'], 'metadata' => []],
            $email->toArray(),
        );
    }

    public function testOptionalFieldsAreOmittedUntilSet(): void
    {
        // The contract: optional fields never appear in the payload unless provided.
        $bare = (new Email('a@x.com', 'b@y.com'))->toArray();

        foreach (['replyTo', 'cc', 'unsubscribeGroup', 'locale', 'timezone', 'templateId'] as $key) {
            self::assertArrayNotHasKey($key, $bare);
        }
    }

    public function testCarriesEveryOptionalFieldUnderTheApiKeyNames(): void
    {
        $email = new Email(
            from: 'a@x.com',
            to: 'b@y.com',
            templateId: 'tpl_123',
            data: ['k' => 'v'],
            metadata: ['order_id' => 'o_9'],
            replyTo: 'support@x.com',
            cc: ['ops@x.com'],
            unsubscribeGroup: 'receipts',
            locale: 'nl',
            timezone: 'Europe/Amsterdam',
        );

        self::assertSame([
            'from' => 'a@x.com',
            'to' => 'b@y.com',
            'templateId' => 'tpl_123',
            'data' => ['k' => 'v'],
            'metadata' => ['order_id' => 'o_9'],
            'replyTo' => 'support@x.com',
            'cc' => ['ops@x.com'],
            'unsubscribeGroup' => 'receipts',
            'locale' => 'nl',
            'timezone' => 'Europe/Amsterdam',
        ], $email->toArray());
    }
}
