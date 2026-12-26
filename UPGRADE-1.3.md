# Updating to 1.3

1.3 fixes a security issue in the HTML export: **update as soon as possible if you show exported documents in a page**.
The API stays compatible with 1.2, but some outputs change.

## Requirements
- PHP >= 8.1. Earlier releases announced PHP 7.4, but the HTML export already used PHP 8.0 syntax.

## HTML export
- **The values of the document are escaped** (texts, titles, links, mentions, statuses, code...). Before, a text such as
  `<script>` was written as is in the page. If you escaped the texts yourself before building or loading a document,
  stop doing it, otherwise they are escaped twice.
- A link whose scheme is not allowed by the Atlassian editor (`javascript:`, `data:`...) is exported as its text only.
- A text color or a cell background that is not a CSS color is left out.
- The `code` mark is exported as `<code>` instead of `<pre>`, which is not allowed in a paragraph: adapt your stylesheet.
- Dates are exported in UTC, as Atlassian stores them. Before, they could be one day off depending on the time zone of PHP.
- Header cells have their `colspan`, `rowspan` and background, and ordered lists their `start`.
- The media of a panel follow `includeMedia()`, and an external media is exported as an `<img>`.

## JSON
- Task lists and task items are serialized with their `localId` (empty when unknown) and `state`, which the ADF schema
  requires. Before, they were lost.
- `Table::load()`, `Mention::load()`, `Expand::load()` and `CodeBlock::load()` accept the documents without the
  attributes that are optional in the ADF schema.
- An unknown node or mark type throws an `InvalidArgumentException` naming it, instead of a PHP `Error`.
- `InlineCard::getData()` can return an array: the JSON-LD data of a card is an object.
- `Expand::getTitle()` returns `null` when the document has no title.
