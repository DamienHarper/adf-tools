---
id: getting-started
title: Getting started
sidebar_position: 2
description: "Install adf-tools, build a first ADF document and send it to Jira."
---
# Getting started

## Installation

```bash
composer require damienharper/adf-tools
```

`adf-tools` needs PHP 8.4 or later, with the extensions `json` and `mbstring`.

## A first document

A document is a tree of nodes, whose root is a `Document`. Each method adds a node: a block (`paragraph()`,
`bulletList()`...) is returned to be filled, and `end()` goes back to its parent.

```php
use DH\Adf\Enum\PanelType;
use DH\Adf\Node\Block\Document;

$document = new Document()
    ->heading(2)
        ->text('Release 1.4')
    ->end()
    ->paragraph()
        ->text('See the ')
        ->link('release notes', 'https://example.com/releases/1.4')
        ->text('.')
    ->end()
    ->panel(PanelType::Warning)
        ->paragraph()
            ->text('The database has to be migrated.')
        ->end()
    ->end()
;
```

## Sending it to Jira

A document is what the version 3 of the Jira REST API calls an "Atlassian Document": give it to `json_encode()` as is.

```php
$body = json_encode([
    'fields' => [
        'project' => ['key' => 'PRJ'],
        'issuetype' => ['name' => 'Task'],
        'summary' => 'Release 1.4',
        'description' => $document,
    ],
], JSON_THROW_ON_ERROR);
```

`$document->toJson()` returns the JSON of the document alone.

## Showing a description of Jira

```php
use DH\Adf\Exporter\HtmlExporter;
use DH\Adf\Node\Block\Document;

// the body of a response of the API
$response = '{"fields":{"description":{"version":1,"type":"doc","content":[{"type":"paragraph","content":[{"type":"text","text":"Hello"}]}]}}}';
$description = json_decode($response, true)['fields']['description'];

echo new HtmlExporter()->export(Document::load($description));
```

```html
<div class="adf-container"><p>Hello</p></div>
```

The exporters escape the values of the document: the result can be shown in a page. See
[Exporting a document](exporting.md).
