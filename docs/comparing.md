---
id: comparing
title: Comparing two versions
sidebar_position: 8
description: "Compare two versions of an ADF document: list the blocks that changed, and show the added and removed words in HTML, Markdown or plain text."
---
# Comparing two versions

`Differ` compares two versions of a document, such as a description before and after an edit: the blocks first, then the
words of the ones that look alike.

```php
use DH\Adf\Diff\Differ;
use DH\Adf\Exporter\HtmlExporter;
use DH\Adf\Node\Block\Document;

$old = new Document()
    ->paragraph()->text('Due on Monday.')->end()
    ->bulletList()
        ->item()->paragraph()->text('Write the docs')->end()->end()
        ->item()->paragraph()->text('Tag the release')->end()->end()
    ->end()
;
$new = new Document()
    ->paragraph()->text('Due on Friday.')->end()
    ->bulletList()
        ->item()->paragraph()->text('Write the docs')->end()->end()
    ->end()
;

$diff = new Differ()->compare($old, $new);

echo new HtmlExporter(containerClass: null)->export($diff->getDocument());
```

```html
<p>Due on <del class="adf-deleted">Monday</del><ins class="adf-inserted">Friday</ins>.</p><ul><li><p>Write the docs</p></li><li><p><del class="adf-deleted">Tag the release</del></p></li></ul>
```

## Showing the changes

`getDocument()` returns a document with the content of both versions, where what changed has an `Inserted` or a `Deleted`
mark. The three exporters write them:

| Exporter | Inserted | Deleted |
|---|---|---|
| `HtmlExporter` | `<ins class="adf-inserted">` | `<del class="adf-deleted">` |
| `MarkdownExporter` | `<ins>` | `~~`, or `<del>` where Markdown does not allow it |
| `PlainTextExporter` | `{+text+}` | `[-text-]` |

In Markdown, a block of code becomes a `diff` one, with `+` and `-` before its lines.

```php
use DH\Adf\Exporter\PlainTextExporter;

echo new PlainTextExporter()->export($diff->getDocument());
```

```text
Due on [-Monday-]{+Friday+}.

- Write the docs
- [-Tag the release-]
```

[Custom renderers](exporting.md#custom-renderers) take these marks too, for example to show the new version only, with its
changes:

```php
use DH\Adf\Diff\Deleted;

$exporter = new PlainTextExporter(renderers: [Deleted::class => static fn (): string => '']);
```

This document is made to be shown: do not send it to Jira or Confluence, which do not know these marks.

## Listing the changes

`isEmpty()` tells whether the versions are the same, and `getChanges()` lists the blocks that are not, with the nodes of
both versions:

```php
foreach ($diff->getChanges() as $change) {
    echo $change->type->value, ': ', ($change->new ?? $change->old)->getType(), "\n";
}
```

```text
changed: paragraph
removed: listItem

```

| Type | `old` | `new` |
|---|---|---|
| `ChangeType::Added` | `null` | The added block |
| `ChangeType::Removed` | The removed block | `null` |
| `ChangeType::Changed` | The block before | The block after |

## What is compared

- A change of format is a change: a word put in bold is deleted, then inserted in bold.
- A change of attributes alone, such as the level of a heading or the state of a task, is in `getChanges()`. The document
  shows the new version, without mark.
- A moved block is removed from a place and added to another.
- The local IDs are left out: they do not show, and the editors change them. So is the way a text is split into nodes.
- In a very long text, of more than about a thousand words, or between many blocks, what is between the first and the last
  difference can be shown as replaced as a whole.
