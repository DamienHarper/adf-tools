<?php

declare(strict_types=1);

namespace DH\Adf\Tests\Node\Mark;

use DH\Adf\Node\Mark\Link;
use PHPUnit\Framework\Attributes\Small;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[Small]
final class LinkTest extends TestCase
{
    public function testLink(): void
    {
        $link = new Link('https://example.com');
        $doc = $link->toJson();

        $this->assertJsonStringEqualsJsonString($doc, json_encode([
            'type' => 'link',
            'attrs' => [
                'href' => 'https://example.com',
            ],
        ]));
    }

    public function testWithTitle(): void
    {
        $link = new Link('https://example.com', 'a title');
        $doc = $link->toJson();

        $this->assertJsonStringEqualsJsonString($doc, json_encode([
            'type' => 'link',
            'attrs' => [
                'href' => 'https://example.com',
                'title' => 'a title',
            ],
        ]));
    }

    public function testWithId(): void
    {
        $link = new Link('https://example.com', null, 'linkId');
        $doc = $link->toJson();

        $this->assertJsonStringEqualsJsonString($doc, json_encode([
            'type' => 'link',
            'attrs' => [
                'href' => 'https://example.com',
                'id' => 'linkId',
            ],
        ]));
    }

    public function testWithCollection(): void
    {
        $link = new Link('https://example.com', null, null, 'linkCollectionId');
        $doc = $link->toJson();

        $this->assertJsonStringEqualsJsonString($doc, json_encode([
            'type' => 'link',
            'attrs' => [
                'href' => 'https://example.com',
                'collection' => 'linkCollectionId',
            ],
        ]));
    }

    public function testWithOccurrenceKey(): void
    {
        $link = new Link('https://example.com', null, null, null, 'linkOccurrenceKey');
        $doc = $link->toJson();

        $this->assertJsonStringEqualsJsonString($doc, json_encode([
            'type' => 'link',
            'attrs' => [
                'href' => 'https://example.com',
                'occurrenceKey' => 'linkOccurrenceKey',
            ],
        ]));
    }
}
