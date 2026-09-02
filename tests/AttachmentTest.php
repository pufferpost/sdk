<?php

declare(strict_types=1);

namespace PufferPost\Sdk\Tests;

use PHPUnit\Framework\TestCase;
use PufferPost\Sdk\Attachment;

final class AttachmentTest extends TestCase
{
    public function testCarriesAlreadyEncodedContentVerbatim(): void
    {
        $attachment = new Attachment('invoice.pdf', 'application/pdf', 'YWJj');

        self::assertSame(
            ['filename' => 'invoice.pdf', 'contentType' => 'application/pdf', 'content' => 'YWJj'],
            $attachment->toArray(),
        );
    }

    public function testFromContentsBase64EncodesRawBytes(): void
    {
        $attachment = Attachment::fromContents('hello.txt', 'text/plain', 'abc');

        self::assertSame('YWJj', $attachment->content);
        self::assertSame('hello.txt', $attachment->filename);
        self::assertSame('text/plain', $attachment->contentType);
    }
}
