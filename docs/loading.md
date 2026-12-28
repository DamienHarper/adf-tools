---
id: loading
title: Loading a document
sidebar_position: 5
description: "Load ADF documents from JSON or from an array, keep the elements the library does not know, check them in strict mode, and walk through the nodes."
---
# Loading a document

## From JSON

```php
use DH\Adf\Node\Block\Document;

$json = <<<'JSON'
    {
        "version": 1,
        "type": "doc",
        "content": [
            {
                "type": "paragraph",
                "content": [
                    {"type": "text", "text": "See "},
                    {"type": "text", "text": "the docs", "marks": [{"type": "link", "attrs": {"href": "https://example.com/docs"}}]}
                ]
            }
        ]
    }
    JSON;

$document = Document::fromJson($json);
```

## From an array

When the JSON is already decoded, as an array:

```php
$document = Document::load(json_decode($json, true));
```

Prefer `fromJson()` when you have the JSON of the document: `json_decode()` turns an empty object of the attributes
(`{}`) into an empty array, which is written back as `[]`.

`load()` exists on every node and every mark, to load a part of a document.

## Unknown elements

Atlassian adds nodes, marks and attributes to the format. A document that has some is loaded all the same, and nothing is
lost when it is written back:

- an unknown node, or one whose attributes are not valid, is an `UnknownNode`: `getType()` and `getData()` return what the
  document says. Its content is loaded, and exported.
- an unknown mark is an `UnknownMark`, and the exporters leave it out.
- an unknown attribute is returned by `getAttributes()`.

```php
use DH\Adf\Node\UnknownNode;

$document = Document::fromJson('{"version":1,"type":"doc","content":[{"type":"brandNew","attrs":{"size":3}}]}');
$node = $document->getContent()[0];

if ($node instanceof UnknownNode) {
    echo $node->getType(), ' ', $node->toJson();
}
```

```text
brandNew {"type":"brandNew","attrs":{"size":3}}
```

With `strict: true`, `load()` and `fromJson()` throw an `\InvalidArgumentException` instead. It suits a document you made,
less one of the Atlassian APIs.

```php
try {
    Document::fromJson('{"version":1,"type":"doc","content":[{"type":"brandNew"}]}', strict: true);
} catch (InvalidArgumentException $exception) {
    echo $exception->getMessage();
}
```

```text
Unknown node type "brandNew".
```

In both modes, a JSON which is not a document (without `type`, with a `content` which is not a list...) throws an
`\InvalidArgumentException`, and a malformed one a `\JsonException`.

## Walking through a document

`getContent()` returns the children of a block, `getMarks()` the marks of a node, `getParent()` its parent, and each class
has a getter for each of its attributes. To list the links of a document, for example:

```php
use DH\Adf\Node\BlockNode;
use DH\Adf\Node\Mark\Link;
use DH\Adf\Node\Node;

function findLinks(Node $node): array
{
    $links = [];

    foreach ($node->getMarks() as $mark) {
        if ($mark instanceof Link) {
            $links[] = $mark->getHref();
        }
    }

    foreach ($node instanceof BlockNode ? $node->getContent() : [] as $child) {
        $links = [...$links, ...findLinks($child)];
    }

    return $links;
}

echo implode("\n", findLinks(Document::fromJson($json)));
```

```text
https://example.com/docs
```
