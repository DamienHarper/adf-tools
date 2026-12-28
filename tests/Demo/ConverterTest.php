<?php

declare(strict_types=1);

namespace DH\Adf\Tests\Demo;

use DH\Adf\Demo\Converter;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Small;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
#[Small]
final class ConverterTest extends TestCase
{
    private const string DOCUMENT = '{"version":1,"type":"doc","content":[{"type":"paragraph","content":[{"type":"text","text":"<b>","marks":[{"type":"strong"}]}]}]}';

    public function testConvert(): void
    {
        $result = new Converter()->convert(self::DOCUMENT);

        $this->assertSame(1, $result['documents']);
        $this->assertSame('<div class="adf-container"><p><strong>&lt;b&gt;</strong></p></div>', $result['html']);
        $this->assertSame('**\<b>**', $result['markdown']);
        $this->assertSame('<b>', $result['text']);
        $this->assertStringContainsString("->strong('<b>')", $result['php']);
        $this->assertStringContainsString('<span style="color: var(--php-string)">\'&lt;b&gt;\'</span>', $result['highlightedPhp']);
        $this->assertSame([], $result['omissions']);
        $this->assertNull($result['warning']);
    }

    #[DataProvider('provideExamplesCases')]
    public function testExamples(string $example, int $documents, ?string $warning): void
    {
        $result = new Converter()->convert((string) file_get_contents(\dirname(__DIR__, 2).'/demo/examples/'.$example.'.json'));

        $this->assertSame($documents, $result['documents']);
        $this->assertSame($warning, $result['warning']);
        $this->assertSame(null === $warning, [] === $result['omissions']);
    }

    /**
     * @return iterable<string, array{string, int, null|string}>
     */
    public static function provideExamplesCases(): iterable
    {
        yield 'issue' => ['issue', 1, null];

        yield 'page' => ['page', 1, null];

        yield 'response of the API' => ['api', 2, null];

        yield 'unknown elements' => ['unknown', 1, 'Unknown mark type "sparkle".'];
    }

    public function testDocumentInAString(): void
    {
        // the body of a page in the API of Confluence
        $json = json_encode(['body' => ['atlas_doc_format' => ['value' => self::DOCUMENT]]], JSON_THROW_ON_ERROR);

        $this->assertSame('<b>', new Converter()->convert($json)['text']);
    }

    public function testNoDocument(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('There is no ADF document in this JSON');

        new Converter()->convert('{"type":"paragraph"}');
    }
}
