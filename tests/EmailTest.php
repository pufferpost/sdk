<?php

declare(strict_types=1);

namespace PufferPost\Sdk\Tests;

use PufferPost\Sdk\Email;
use PHPUnit\Framework\TestCase;

final class EmailTest extends TestCase
{
    public function testToArrayMapsEveryField(): void
    {
        $email = new Email('a@x.com', 'b@y.com', 'welcome', ['k' => 'v'], ['order_id' => 'o_9']);

        self::assertSame(
            ['from' => 'a@x.com', 'to' => 'b@y.com', 'template' => 'welcome', 'data' => ['k' => 'v'], 'metadata' => ['order_id' => 'o_9']],
            $email->toArray(),
        );
    }

    public function testFromTemplateDefaultsDataAndMetadataToEmpty(): void
    {
        $email = Email::fromTemplate('a@x.com', 'b@y.com', 'welcome');

        self::assertSame([], $email->data);
        self::assertSame([], $email->metadata);
        self::assertSame('welcome', $email->template);
    }

    public function testSendsByTemplateId(): void
    {
        $email = Email::fromTemplateId('a@x.com', 'b@y.com', 'tpl_123', ['k' => 'v']);

        self::assertSame(
            ['from' => 'a@x.com', 'to' => 'b@y.com', 'templateId' => 'tpl_123', 'data' => ['k' => 'v'], 'metadata' => []],
            $email->toArray(),
        );
        // The slug key is absent when sending by id (the API needs exactly one).
        self::assertArrayNotHasKey('template', $email->toArray());
    }

    public function testOptionalFieldsAreOmittedUntilSet(): void
    {
        // The contract: optional fields never appear in the payload unless provided.
        $bare = Email::fromTemplate('a@x.com', 'b@y.com', 'welcome')->toArray();

        foreach (['replyTo', 'cc', 'unsubscribeGroup', 'locale', 'timezone', 'templateId'] as $key) {
            self::assertArrayNotHasKey($key, $bare);
        }
    }

    public function testCarriesEveryOptionalFieldUnderTheApiKeyNames(): void
    {
        $email = new Email(
            from: 'a@x.com',
            to: 'b@y.com',
            template: 'welcome',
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
            'template' => 'welcome',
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
