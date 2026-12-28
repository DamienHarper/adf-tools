---
id: index
title: Introduction
slug: /
description: "Overview of adf-tools, a PHP library to build, read and export documents in the Atlassian Document Format (ADF)."
---
# adf-tools

`adf-tools` builds, imports, reads and exports documents in the [Atlassian Document Format](https://developer.atlassian.com/cloud/jira/platform/apis/document/structure/)
(ADF), the JSON format of the rich texts of Jira Cloud and Confluence Cloud: descriptions, comments, pages...

- **Build** a document with a fluent interface, checked against the ADF schema: [Building a document](building.md)
- **Import** Markdown and HTML, always as a valid document: [Importing Markdown and HTML](importing.md)
- **Load** the documents of the Atlassian APIs without losing anything, even what this library does not know:
  [Loading a document](loading.md)
- **Export** them to HTML, to Markdown or to plain text, with your own rendering of any element:
  [Exporting a document](exporting.md)

```php
use DH\Adf\Exporter\MarkdownExporter;
use DH\Adf\Node\Block\Document;

$document = new Document()
    ->paragraph()
        ->text('Hello ')
        ->strong('world')
        ->text('!')
    ->end()
;

echo new MarkdownExporter()->export($document);
```

```markdown
Hello **world**!
```

The [online demo](https://damienharper.github.io/adf-tools/) shows what the library does with a document you paste, and
the PHP code that builds it.

## Pages

| Page | Content |
|---|---|
| [Getting started](getting-started.md) | Installation, first document, sending it to Jira |
| [Building a document](building.md) | Fluent interface, node objects, marks, what is checked |
| [Importing Markdown and HTML](importing.md) | From a changelog, a rich text editor, a language model: options, custom readers, what is adapted |
| [Loading a document](loading.md) | From JSON or an array, unknown elements, strict mode, walking through a document |
| [Exporting a document](exporting.md) | HTML, Markdown, plain text, media, custom renderers, security |
| [Nodes and marks](reference.md) | Every node and mark, their arguments and where they go |
| [Upgrading to 2.0](upgrade/v2.md) | What changes from 1.x |

## Versions

| Version | Status | PHP |
|---|---|---|
| 2.x | Active development | >= 8.4 |
| 1.x | Bug and security fixes | >= 8.1 |

The nodes and the marks follow the official JSON schema of the format,
[`@atlaskit/adf-schema`](https://www.npmjs.com/package/@atlaskit/adf-schema): a weekly job tells when it changes.
