---
id: splitting
title: Splitting by section
sidebar_position: 9
description: "Split an ADF document at its headings, with the titles above each section and a maximum length, for a search index or retrieval-augmented generation (RAG)."
---
# Splitting by section

`SectionSplitter` splits a document at its headings. A search index, or a language model which answers from your pages (RAG),
then works on short texts that say where they come from.

```php
use DH\Adf\Exporter\MarkdownExporter;
use DH\Adf\Node\Block\Document;
use DH\Adf\Splitter\SectionSplitter;

$document = new Document()
    ->paragraph()->text('How we work.')->end()
    ->heading(1)->text('Deployment')->end()
    ->heading(2)->text('Production')->end()
    ->paragraph()->text('On Tuesday, after the tests.')->end()
    ->heading(2)->text('Rollback')->end()
    ->paragraph()->text('Run the previous release again.')->end()
;

$exporter = new MarkdownExporter();

foreach (new SectionSplitter()->split($document) as $section) {
    echo '[', implode(' > ', $section->titles), '] ', $exporter->export($section->document), "\n";
}
```

```text
[] How we work.
[Deployment > Production] On Tuesday, after the tests.
[Deployment > Rollback] Run the previous release again.

```

| Property | Content |
|---|---|
| `titles` | The titles above the section, its own one last; empty before the first heading |
| `heading` | The `Heading` of the section in the original document, or `null` |
| `document` | The content of the section, without its heading, as a `Document` to export or to search |
| `part` | The number of the part, from 1, when the section was too long |

Put the titles in the text you index: "On Tuesday, after the tests." alone does not tell what it is about.

The document is not changed. The columns of a Confluence layout are read one after the other. The headings inside another
block, such as a panel or an expand, do not start a section. A heading without content makes no section.

## Options

| Argument | Default | Description |
|---|---|---|
| `maxLevel` | `6` | Level up to which a heading starts a section; the other ones stay in the content |
| `maxLength` | `null` | Length beyond which a section is split into parts |
| `length` | Number of characters | Returns the length of a Markdown text: `fn (string $text): int` |

## Long sections

With `maxLength`, a long section is split between two blocks. A long list, table, panel, quote or expand is split too:
the header of a table is repeated in each part, and the numbers of a list go on.

```php
$document = new Document();
$table = $document->table();
$table->row()
    ->header()->paragraph()->text('Service')->end()->end()
    ->header()->paragraph()->text('Owner')->end()->end()
;

foreach (['API' => 'Leia', 'Front' => 'Luke', 'Search' => 'Han'] as $service => $owner) {
    $table->row()
        ->cell()->paragraph()->text($service)->end()->end()
        ->cell()->paragraph()->text($owner)->end()->end()
    ;
}

foreach (new SectionSplitter(maxLength: 70)->split($document) as $section) {
    echo $exporter->export($section->document), "\n\n";
}
```

```markdown
| Service | Owner |
| --- | --- |
| API | Leia |
| Front | Luke |

| Service | Owner |
| --- | --- |
| Search | Han |


```

A paragraph, a block of code, an item of a list, a row of a table and a table with cells merged over several rows are never
cut: a part can be longer than `maxLength` when one of them is. The titles are not counted.

The models count in tokens. Give the function of your tokenizer, or an estimate:

```php
$splitter = new SectionSplitter(maxLength: 500, length: fn (string $text): int => intdiv(mb_strlen($text), 4));
```
