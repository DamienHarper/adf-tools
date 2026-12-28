---
id: templates
title: Templates
sidebar_position: 7
description: "Fill the variables of an ADF document from PHP: texts, line breaks, mentions, lists, whole documents, attributes and URLs."
---
# Templates

A template is a document with variables, written `{{ name }}`. It suits tickets created in series, or a text that someone
else than a developer writes in Jira, and that your application loads through the API.

```php
use DH\Adf\Exporter\MarkdownExporter;
use DH\Adf\Node\Block\Document;
use DH\Adf\Node\Inline\Mention;
use DH\Adf\Template\Template;

$document = new Document()
    ->paragraph()
        ->text('Install ')
        ->strong('{{ product }}')
        ->text(' at {{ client }}. Ask {{ contact }} for the ')
        ->link('access', 'https://example.com/clients?name={{ client }}')
        ->text('.')
    ->end()
    ->paragraph()->text('{{ steps }}')->end()
;

$template = new Template($document);
echo implode(', ', $template->getVariables());
```

```text
product, client, contact, steps
```

`render()` returns a new document each time, and does not change the template:

```php
use DH\Adf\Node\Block\OrderedList;
use DH\Adf\Node\Block\Paragraph;
use DH\Adf\Node\Child\ListItem;
use DH\Adf\Node\Inline\Text;

$steps = new OrderedList();

foreach (['Create the account', 'Send the invitation'] as $step) {
    $steps->append(new ListItem()->append(new Paragraph()->append(new Text($step))));
}

$ticket = $template->render([
    'product' => 'adf-tools',
    'client' => 'Smith & Co',
    'contact' => new Mention('42', '@Luke'),
    'steps' => $steps,
]);

echo new MarkdownExporter()->export($ticket);
```

```markdown
Install **adf-tools** at Smith & Co. Ask @Luke for the [access](https://example.com/clients?name=Smith%20%26%20Co).

1. Create the account
2. Send the invitation
```

## Values

| Value | Result |
|---|---|
| Text, number, `\Stringable` | A text with the marks of the variable, and a line break for each of its lines |
| Inline node, or a list of them | The nodes, in the text |
| Block, or a list of them | The blocks, instead of the paragraph: it can only have the variable |
| `Document` | Its content, as blocks |
| `null` or `''` | Nothing; the paragraph stays, even empty |
| `[]` | Nothing, and no paragraph when it only has the variable |

- A variable without value throws an `\InvalidArgumentException`, which lists the missing ones. With `ignoreMissing: true`,
  it is left as it is: use it when your documents have other texts between double braces.
- A value is never read as a template: `{{ contact }}` in the name of a client stays a text.
- A variable can be in several texts, when a part of it is in bold for example: it gets the marks of its beginning.

A name starts with a letter or `_`, then has letters, digits, `_`, `-` and `.`. A dot is a part of the name: the value of
`{{ client.name }}` is the one of the key `client.name`.

## Attributes

The variables are replaced in the attributes that are texts too: the title of an expand, the text of a status, the URL of a
link or of a card... Their value can only be a text or a number.

In a URL, a value is encoded, except at its beginning: with `{{ url }}/search?q={{ query }}`, `url` is written as it is, and
`query` is encoded. When the value of `url` comes from a user, check it: the exporters leave out the `javascript:` URLs, but
the document has them.

## Several items

There is no loop in a template: build the repeated part in PHP, as the list above, or render a second template for each item
and put the results together:

```php
$item = new Template(new Document()->heading(2)->text('{{ name }}')->end()->paragraph()->text('{{ text }}')->end());
$page = new Document();

foreach (['1.4' => 'Templates', '1.3' => 'Security'] as $name => $text) {
    $page->append(...$item->render(['name' => $name, 'text' => $text])->getContent());
}

echo new MarkdownExporter()->export($page);
```

```markdown
## 1.4

Templates

## 1.3

Security
```
