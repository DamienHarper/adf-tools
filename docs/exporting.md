---
id: exporting
title: Exporting a document
sidebar_position: 10
description: "Export ADF documents to HTML, GitHub Flavored Markdown or plain text: options, media, custom renderers and security."
---
# Exporting a document

An exporter turns a document, or any node of it, into a string. The three of them only differ by their options:

```php
use DH\Adf\Exporter\HtmlExporter;
use DH\Adf\Exporter\MarkdownExporter;
use DH\Adf\Exporter\PlainTextExporter;
use DH\Adf\Node\Block\Document;

$document = new Document()
    ->paragraph()
        ->text('See the ')
        ->link('docs', 'https://example.com')
    ->end()
    ->bulletList()
        ->item()
            ->paragraph()->strong('item')->end()
        ->end()
    ->end()
;

echo new HtmlExporter()->export($document), "\n\n";
echo new MarkdownExporter()->export($document), "\n\n";
echo new PlainTextExporter()->export($document);
```

```text
<div class="adf-container"><p>See the <a href="https://example.com">docs</a></p><ul><li><p><strong>item</strong></p></li></ul></div>

See the [docs](https://example.com)

- **item**

See the docs

- item
```

## HTML

`HtmlExporter` writes the elements HTML has (`<p>`, `<ul>`, `<strong>`...), and classes starting with `adf-` on the
others, for your stylesheet: `adf-panel adf-panel-warning`, `adf-status adf-status-blue`, `adf-mention`...

| Argument | Default | Description |
|---|---|---|
| `containerClass` | `'adf-container'` | Class of the `<div>` around the document; `null` for the content alone |
| `includeMedia` | `false` | Exports the images; see [Media](#media) |
| `mediaUrl` | `null` | Returns the URL of a media; see [Media](#media) |
| `renderers` | `[]` | See [Custom renderers](#custom-renderers) |

```php
$paragraph = new Document()->paragraph()->text('Hello')->end();

echo new HtmlExporter(containerClass: null)->export($paragraph);
```

```html
<p>Hello</p>
```

## Markdown

`MarkdownExporter` writes [GitHub Flavored Markdown](https://github.github.com/gfm/), which [`MarkdownImporter`](importing.md) reads back. What Markdown cannot tell is written
in HTML or left out:

| ADF | Markdown |
|---|---|
| Panel | [Alert](https://docs.github.com/en/get-started/writing-on-github/getting-started-with-writing-and-formatting-on-github/basic-writing-and-formatting-syntax#alerts) (`> [!NOTE]`), or a quote inside another block |
| Table | Table whose cells are on one line, `<br>` between their blocks. Without header row in the document, the header is empty |
| Merged cells | The content in the first cell, the others empty |
| Tasks | `- [ ]` and `- [x]` |
| Expand | Its title in bold, then its content |
| Underline, subscript, superscript | `<u>`, `<sub>`, `<sup>` |
| Bold or italic that Markdown cannot delimit, as in the middle of a word | `<strong>`, `<em>`, `<del>` |
| Colors, alignment, layouts | Left out |

It takes `includeMedia`, `mediaUrl` and `renderers`.

## Plain text

`PlainTextExporter` writes the text without any syntax, for a search index, a notification or a summary. Lists keep their
markers, and the cells of a table are separated by ` | `. An image is exported as its alternative text.

| Argument | Default | Description |
|---|---|---|
| `includeLinkUrls` | `false` | Writes the URL of a link after its text: `docs (https://example.com)` |
| `renderers` | `[]` | See [Custom renderers](#custom-renderers) |

## Media

The media are left out of the HTML and of the Markdown by default. `includeMedia: true` exports the ones that have a URL,
the external ones.

The others are hosted by Atlassian and the document only has their identifier: `mediaUrl` returns their URL, for example
the one of a page of your application which downloads the attachment through the
[API](https://developer.atlassian.com/cloud/jira/platform/rest/v3/api-group-issue-attachments/). A media for which it
returns `null` is left out.

```php
use DH\Adf\Node\Child\Media;
use DH\Adf\Node\Inline\MediaInline;

$exporter = new HtmlExporter(
    containerClass: null,
    mediaUrl: static fn (Media|MediaInline $media): ?string => '/attachments/'.$media->getId(),
);

echo $exporter->export(new Document()->mediaGroup()->media('1234', 'file', 'collection', alt: 'Plan')->end()->end());
```

```html
<div class="adf-mediagroup"><img class="adf-media" src="/attachments/1234" alt="Plan"></div>
```

## Custom renderers

A renderer replaces the output of a class of nodes or of marks. It receives the element, its content already exported,
and the exporter:

```php
use DH\Adf\Node\Block\Panel;
use DH\Adf\Node\Inline\Mention;
use DH\Adf\Node\UnknownNode;

$exporter = new HtmlExporter(containerClass: null, renderers: [
    Mention::class => static fn (Mention $mention): string => sprintf(
        '<a href="/users/%s">%s</a>',
        rawurlencode($mention->getId()),
        HtmlExporter::escape($mention->getText() ?? ''),
    ),
    Panel::class => static fn (Panel $panel, string $content): string => '<aside>'.$content.'</aside>',
    UnknownNode::class => static fn (): string => '',
]);

echo $exporter->export(new Document()->panel()->paragraph()->mention('42', '@Luke & Leia')->end()->end());
```

```html
<aside><p><a href="/users/42">@Luke &amp; Leia</a></p></aside>
```

The result is written as is: **escape the values of the document**, with `HtmlExporter::escape()` for HTML.

To export to another format, extend `AbstractExporter`, or implement `ExporterInterface`.

## Security

A document comes from the users of Jira or of Confluence, so its values are not to be trusted:

- `HtmlExporter` escapes every value. Do not escape them before.
- A link or an image whose URL has a scheme the Atlassian editor does not allow (`javascript:`, `data:`...) is left out;
  the text of the link stays.
- A color which is not a CSS color is left out.
- `MarkdownExporter` escapes the Markdown and HTML syntax and leaves out the same links. The result is a Markdown
  source: show it through a renderer you trust, or use `HtmlExporter`.
