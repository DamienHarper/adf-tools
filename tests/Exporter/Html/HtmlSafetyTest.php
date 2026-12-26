<?php

declare(strict_types=1);

namespace DH\Adf\Tests\Exporter\Html;

use DH\Adf\Exporter\Html\Block\DocumentExporter;
use DH\Adf\Node\Block\Document;
use DH\Adf\Node\Block\MediaSingle;
use DH\Adf\Node\Child\Media;
use DH\Adf\Node\Node;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Small;
use PHPUnit\Framework\TestCase;

/**
 * The content of a document comes from the users of Jira or Confluence: none of it can be trusted in a page.
 *
 * @internal
 */
#[Small]
final class HtmlSafetyTest extends TestCase
{
    private const string PAYLOAD = '"><script>alert(1)</script>';

    public function testTextIsEscaped(): void
    {
        $document = new Document()->paragraph()->text('a < b && "c" '.self::PAYLOAD)->end();
        $this->assertInstanceOf(Node::class, $document);

        $this->assertSame('<p>a &lt; b &amp;&amp; "c" "&gt;&lt;script&gt;alert(1)&lt;/script&gt;</p>', $this->export($document));
    }

    public function testMarkedTextIsEscapedOnce(): void
    {
        $document = Document::load(['type' => 'doc', 'content' => [['type' => 'paragraph', 'content' => [
            ['type' => 'text', 'text' => 'a & b', 'marks' => [['type' => 'strong'], ['type' => 'em']]],
        ]]]]);

        $this->assertSame('<p><em><strong>a &amp; b</strong></em></p>', $this->export($document));
    }

    public function testInvalidUtf8IsNotLost(): void
    {
        $document = new Document()->paragraph()->text("caf\xE9 noir")->end();
        $this->assertInstanceOf(Node::class, $document);

        $this->assertSame("<p>caf\u{FFFD} noir</p>", $this->export($document));
    }

    #[DataProvider('provideEveryUserValueIsEscapedCases')]
    public function testEveryUserValueIsEscaped(array $node): void
    {
        $html = $this->export(Document::load(['type' => 'doc', 'content' => [$node]]));

        $this->assertStringNotContainsString('<script', $html);
        $this->assertStringNotContainsString('"">', $html);
    }

    public static function provideEveryUserValueIsEscapedCases(): iterable
    {
        $inline = static fn (string $type, array $attrs): array => ['type' => 'paragraph', 'content' => [['type' => $type, 'attrs' => $attrs]]];
        $marked = static fn (array $mark): array => ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'x', 'marks' => [$mark]]]];

        yield 'code language' => [['type' => 'codeBlock', 'attrs' => ['language' => self::PAYLOAD]]];

        yield 'expand title' => [['type' => 'expand', 'attrs' => ['title' => self::PAYLOAD]]];

        yield 'mention' => [$inline('mention', ['id' => '1', 'text' => self::PAYLOAD])];

        yield 'mention without text' => [$inline('mention', ['id' => self::PAYLOAD])];

        yield 'status' => [$inline('status', ['text' => self::PAYLOAD, 'color' => 'red'])];

        yield 'emoji' => [$inline('emoji', ['shortName' => self::PAYLOAD, 'id' => self::PAYLOAD])];

        yield 'inline card' => [$inline('inlineCard', ['url' => 'https://example.com/'.self::PAYLOAD])];

        yield 'link' => [$marked(['type' => 'link', 'attrs' => ['href' => 'https://example.com/'.self::PAYLOAD, 'title' => self::PAYLOAD]])];

        yield 'text color' => [$marked(['type' => 'textColor', 'attrs' => ['color' => self::PAYLOAD]])];

        yield 'cell background' => [['type' => 'table', 'content' => [['type' => 'tableRow', 'content' => [
            ['type' => 'tableCell', 'attrs' => ['background' => self::PAYLOAD]],
            ['type' => 'tableHeader', 'attrs' => ['background' => self::PAYLOAD]],
        ]]]]];

        yield 'media' => [['type' => 'mediaSingle', 'attrs' => ['layout' => 'center'], 'content' => [
            ['type' => 'media', 'attrs' => ['type' => 'file', 'id' => '--><script>alert(1)</script>', 'collection' => '']],
        ]]];

        yield 'external media' => [['type' => 'mediaSingle', 'attrs' => ['layout' => 'center'], 'content' => [
            ['type' => 'media', 'attrs' => ['type' => 'external', 'url' => 'https://example.com/'.self::PAYLOAD, 'alt' => self::PAYLOAD]],
        ]]];
    }

    #[DataProvider('provideUnsafeLinkIsNotExportedCases')]
    public function testUnsafeLinkIsNotExported(string $url): void
    {
        $document = new Document()->paragraph()->link('click', $url)->end();
        $this->assertInstanceOf(Node::class, $document);

        $this->assertSame('<p>click</p>', $this->export($document));
    }

    public static function provideUnsafeLinkIsNotExportedCases(): iterable
    {
        yield ['javascript:alert(1)'];

        yield ['JavaScript:alert(1)'];

        yield [" \x01javascript:alert(1)"];

        yield ["java\nscript:alert(1)"];

        yield ["javascript\t:alert(1)"];

        yield ['data:text/html,<script>alert(1)</script>'];

        yield ['vbscript:msgbox(1)'];
    }

    #[DataProvider('provideSafeLinkIsExportedCases')]
    public function testSafeLinkIsExported(string $url, string $href): void
    {
        $document = new Document()->paragraph()->link('click', $url)->end();
        $this->assertInstanceOf(Node::class, $document);

        $this->assertSame('<p><a href="'.$href.'" title="">click</a></p>', $this->export($document));
    }

    public static function provideSafeLinkIsExportedCases(): iterable
    {
        yield ['https://example.com/?a=1&b=2', 'https://example.com/?a=1&amp;b=2'];

        yield ['mailto:luke@example.com', 'mailto:luke@example.com'];

        yield ['/browse/ABC-1?at=10:30', '/browse/ABC-1?at=10:30'];

        yield ['#anchor', '#anchor'];
    }

    public function testUnsafeExternalMediaIsNotAnImage(): void
    {
        $document = new Document()->append(new MediaSingle('center')->append(new Media('', Media::TYPE_EXTERNAL, '', null, null, null, null, null, 'javascript:alert(1)')));

        $this->assertStringNotContainsString('<img', $this->export($document));
    }

    #[DataProvider('provideColorsCases')]
    public function testColors(string $color, bool $kept): void
    {
        $document = new Document()->paragraph()->color('x', $color)->end();
        $this->assertInstanceOf(Node::class, $document);

        $this->assertSame($kept ? '<p><span style="color: '.$color.'">x</span></p>' : '<p>x</p>', $this->export($document));
    }

    public static function provideColorsCases(): iterable
    {
        yield ['#97a0af', true];

        yield ['red', true];

        yield ['rgb(1, 2, 3)', true];

        yield ['var(--ds-text-accent, #172B4D)', true];

        yield ['red; background: url(https://example.com/track)', false];

        yield ["red\n", false];
    }

    private function export(Document $document): string
    {
        $html = new DocumentExporter($document)->includeMedia()->export();
        $prefix = '<div class="adf-container">';

        $this->assertStringStartsWith($prefix, $html);

        return mb_substr($html, mb_strlen($prefix), -mb_strlen('</div>'));
    }
}
