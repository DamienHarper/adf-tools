---
id: reference
title: Nodes and marks
sidebar_position: 10
description: "Every node and mark of the Atlassian Document Format in adf-tools: classes, builder methods, arguments, where they go and what they contain."
---
# Nodes and marks

Everything the ADF schema defines, read from the code of `adf-tools`. An argument with an enum type also accepts the
value of a case: `PanelType::Info` or `'info'`. Every node but `doc`, `mediaGroup` and `text` also has
an identifier in its document, set with `setLocalId()`.

- [Blocks](#blocks): the structure of a document
- [Children](#children): the parts of a block, such as the rows of a table
- [Inline nodes](#inline-nodes): what goes in a text
- [Marks](#marks): the formatting
- [Enums](#enums)

## Blocks

<!-- reference:nodes Block -->

### `blockCard`

Link displayed as a card, or list of work items.

- Class: `DH\Adf\Node\Block\BlockCard`
- Method: `blockCard()`
- Goes in: [`bodiedExtension`](#bodiedextension), [`bodiedSyncBlock`](#bodiedsyncblock), [`doc`](#doc), [`expand`](#expand), [`layoutColumn`](#layoutcolumn), [`panel`](#panel), [`tableCell`](#tablecell), [`tableHeader`](#tableheader)

| Argument | Type | Default | Description |
|---|---|---|---|
| `$url` | `null\|string` | `null` | URL of the linked page |
| `$data` | `mixed` | `null` | JSON-LD data of the linked page, when there is no URL |
| `$datasource` | `mixed` | `null` | Query and views of a list of work items |
| `$width` | `null\|float\|int` | `null` | Width of the list, in pixels |
| `$layout` | `null\|CardLayout\|string` | `null` | Layout of the list |

### `blockquote`

Quote. [Atlassian documentation](https://developer.atlassian.com/cloud/jira/platform/apis/document/nodes/blockquote)

- Class: `DH\Adf\Node\Block\Blockquote`
- Method: `blockquote()`
- Goes in: [`bodiedExtension`](#bodiedextension), [`bodiedSyncBlock`](#bodiedsyncblock), [`doc`](#doc), [`expand`](#expand), [`layoutColumn`](#layoutcolumn), [`nestedExpand`](#nestedexpand), [`tableCell`](#tablecell), [`tableHeader`](#tableheader)
- Contains: [`bulletList`](#bulletlist), [`codeBlock`](#codeblock), [`extension`](#extension), [`mediaGroup`](#mediagroup), [`mediaSingle`](#mediasingle), [`orderedList`](#orderedlist), [`paragraph`](#paragraph)

### `bodiedExtension`

Extension (macro) with a content.

- Class: `DH\Adf\Node\Block\BodiedExtension`
- Method: `bodiedExtension()`
- Goes in: [`doc`](#doc), [`layoutColumn`](#layoutcolumn)
- Contains: [`blockquote`](#blockquote), [`blockCard`](#blockcard), [`bulletList`](#bulletlist), [`codeBlock`](#codeblock), [`decisionList`](#decisionlist), [`embedCard`](#embedcard), [`extension`](#extension), [`heading`](#heading), [`mediaGroup`](#mediagroup), [`mediaSingle`](#mediasingle), [`orderedList`](#orderedlist), [`panel`](#panel), [`paragraph`](#paragraph), [`rule`](#rule), [`table`](#table), [`taskList`](#tasklist)
- Marks: [`dataConsumer`](#dataconsumer), [`fragment`](#fragment)

| Argument | Type | Default | Description |
|---|---|---|---|
| `$layout` | `null\|ExtensionLayout\|string` |  | Layout of the extension |
| `$extensionType` | `string` |  | Type of the extension, such as `com.atlassian.confluence.macro.core` |
| `$extensionKey` | `string` |  | Key of the extension, such as `toc` |
| `$parameters` | `mixed` | `null` | Parameters of the extension |
| `$localId` | `null\|string` | `null` | Identifier of the node in the document |
| `$text` | `null\|string` | `null` | Text shown when the extension cannot be |

### `bodiedSyncBlock`

Source of a content synchronized in other documents.

- Class: `DH\Adf\Node\Block\BodiedSyncBlock`
- Method: `bodiedSyncBlock()`
- Goes in: [`doc`](#doc)
- Contains: [`blockCard`](#blockcard), [`blockquote`](#blockquote), [`bulletList`](#bulletlist), [`codeBlock`](#codeblock), [`decisionList`](#decisionlist), [`embedCard`](#embedcard), [`expand`](#expand), [`heading`](#heading), [`layoutSection`](#layoutsection), [`mediaGroup`](#mediagroup), [`mediaSingle`](#mediasingle), [`orderedList`](#orderedlist), [`panel`](#panel), [`paragraph`](#paragraph), [`rule`](#rule), [`table`](#table), [`taskList`](#tasklist)
- Marks: [`breakout`](#breakout)

| Argument | Type | Default | Description |
|---|---|---|---|
| `$resourceId` | `string` |  | Identifier of the synchronized content |
| `$localId` | `null\|string` | `null` | Identifier of the node in the document |

### `bulletList`

Bullet list. [Atlassian documentation](https://developer.atlassian.com/cloud/jira/platform/apis/document/nodes/bulletList)

- Class: `DH\Adf\Node\Block\BulletList`
- Method: `bulletList()`
- Goes in: [`blockquote`](#blockquote), [`bodiedExtension`](#bodiedextension), [`bodiedSyncBlock`](#bodiedsyncblock), [`doc`](#doc), [`expand`](#expand), [`layoutColumn`](#layoutcolumn), [`listItem`](#listitem), [`nestedExpand`](#nestedexpand), [`panel`](#panel), [`tableCell`](#tablecell), [`tableHeader`](#tableheader)
- Contains: [`listItem`](#listitem)

### `codeBlock`

Block of code. [Atlassian documentation](https://developer.atlassian.com/cloud/jira/platform/apis/document/nodes/codeBlock)

- Class: `DH\Adf\Node\Block\CodeBlock`
- Method: `codeBlock()`
- Goes in: [`blockquote`](#blockquote), [`bodiedExtension`](#bodiedextension), [`bodiedSyncBlock`](#bodiedsyncblock), [`doc`](#doc), [`expand`](#expand), [`layoutColumn`](#layoutcolumn), [`listItem`](#listitem), [`nestedExpand`](#nestedexpand), [`panel`](#panel), [`tableCell`](#tablecell), [`tableHeader`](#tableheader)
- Contains: [`text`](#text)
- Marks: [`breakout`](#breakout)

| Argument | Type | Default | Description |
|---|---|---|---|
| `$language` | `null\|string` | `null` | Language of the code, such as `php` |
| `$uniqueId` | `null\|string` | `null` | Identifier of the block |
| `$wrap` | `null\|bool` | `null` | Whether the long lines are wrapped |
| `$hideLineNumbers` | `null\|bool` | `null` | Whether the line numbers are hidden |

### `decisionList`

List of decisions.

- Class: `DH\Adf\Node\Block\DecisionList`
- Method: `decisionList()`
- Goes in: [`bodiedExtension`](#bodiedextension), [`bodiedSyncBlock`](#bodiedsyncblock), [`doc`](#doc), [`expand`](#expand), [`layoutColumn`](#layoutcolumn), [`nestedExpand`](#nestedexpand), [`panel`](#panel), [`tableCell`](#tablecell), [`tableHeader`](#tableheader)
- Contains: [`decisionItem`](#decisionitem)

| Argument | Type | Default | Description |
|---|---|---|---|
| `$localId` | `null\|string` | `null` | Identifier of the node in the document |

### `doc`

Root of a document. [Atlassian documentation](https://developer.atlassian.com/cloud/jira/platform/apis/document/structure/#root-block-node)

- Class: `DH\Adf\Node\Block\Document`
- Contains: [`blockCard`](#blockcard), [`blockquote`](#blockquote), [`bodiedExtension`](#bodiedextension), [`bodiedSyncBlock`](#bodiedsyncblock), [`bulletList`](#bulletlist), [`codeBlock`](#codeblock), [`decisionList`](#decisionlist), [`embedCard`](#embedcard), [`expand`](#expand), [`extension`](#extension), [`heading`](#heading), [`layoutSection`](#layoutsection), [`mediaGroup`](#mediagroup), [`mediaSingle`](#mediasingle), [`orderedList`](#orderedlist), [`panel`](#panel), [`paragraph`](#paragraph), [`rule`](#rule), [`syncBlock`](#syncblock), [`table`](#table), [`taskList`](#tasklist)

### `embedCard`

Page embedded in the document.

- Class: `DH\Adf\Node\Block\EmbedCard`
- Method: `embedCard()`
- Goes in: [`bodiedExtension`](#bodiedextension), [`bodiedSyncBlock`](#bodiedsyncblock), [`doc`](#doc), [`expand`](#expand), [`layoutColumn`](#layoutcolumn), [`tableCell`](#tablecell), [`tableHeader`](#tableheader)

| Argument | Type | Default | Description |
|---|---|---|---|
| `$url` | `string` |  | URL of the embedded page |
| `$layout` | `CardLayout\|string` | `CardLayout::Center` | Layout of the card |
| `$width` | `null\|float\|int` | `null` | Width of the card, as a percentage |
| `$originalHeight` | `null\|float\|int` | `null` | Height of the embedded page, in pixels |
| `$originalWidth` | `null\|float\|int` | `null` | Width of the embedded page, in pixels |

### `expand`

Content the reader unfolds. [Atlassian documentation](https://developer.atlassian.com/cloud/jira/platform/apis/document/nodes/expand)

- Class: `DH\Adf\Node\Block\Expand`
- Method: `expand()`
- Goes in: [`bodiedSyncBlock`](#bodiedsyncblock), [`doc`](#doc), [`layoutColumn`](#layoutcolumn)
- Contains: [`blockCard`](#blockcard), [`blockquote`](#blockquote), [`bulletList`](#bulletlist), [`codeBlock`](#codeblock), [`decisionList`](#decisionlist), [`embedCard`](#embedcard), [`extension`](#extension), [`heading`](#heading), [`mediaGroup`](#mediagroup), [`mediaSingle`](#mediasingle), [`nestedExpand`](#nestedexpand), [`orderedList`](#orderedlist), [`panel`](#panel), [`paragraph`](#paragraph), [`rule`](#rule), [`table`](#table), [`taskList`](#tasklist)
- Marks: [`breakout`](#breakout)

| Argument | Type | Default | Description |
|---|---|---|---|
| `$title` | `null\|string` | `null` | Title, always visible |

### `extension`

Extension (macro) without content.

- Class: `DH\Adf\Node\Block\Extension`
- Method: `extension()`
- Goes in: [`blockquote`](#blockquote), [`blockTaskItem`](#blocktaskitem), [`bodiedExtension`](#bodiedextension), [`doc`](#doc), [`expand`](#expand), [`layoutColumn`](#layoutcolumn), [`listItem`](#listitem), [`nestedExpand`](#nestedexpand), [`panel`](#panel), [`tableCell`](#tablecell), [`tableHeader`](#tableheader)
- Marks: [`dataConsumer`](#dataconsumer), [`fragment`](#fragment)

| Argument | Type | Default | Description |
|---|---|---|---|
| `$layout` | `null\|ExtensionLayout\|string` |  | Layout of the extension |
| `$extensionType` | `string` |  | Type of the extension, such as `com.atlassian.confluence.macro.core` |
| `$extensionKey` | `string` |  | Key of the extension, such as `toc` |
| `$parameters` | `mixed` | `null` | Parameters of the extension |
| `$localId` | `null\|string` | `null` | Identifier of the node in the document |
| `$text` | `null\|string` | `null` | Text shown when the extension cannot be |

### `heading`

Heading. [Atlassian documentation](https://developer.atlassian.com/cloud/jira/platform/apis/document/nodes/heading)

- Class: `DH\Adf\Node\Block\Heading`
- Method: `heading()`
- Goes in: [`bodiedExtension`](#bodiedextension), [`bodiedSyncBlock`](#bodiedsyncblock), [`doc`](#doc), [`expand`](#expand), [`layoutColumn`](#layoutcolumn), [`nestedExpand`](#nestedexpand), [`panel`](#panel), [`tableCell`](#tablecell), [`tableHeader`](#tableheader)
- Contains: the [inline nodes](#inline-nodes)
- Marks: [`alignment`](#alignment), [`indentation`](#indentation)

| Argument | Type | Default | Description |
|---|---|---|---|
| `$level` | `int` |  | Level, from 1 to 6 |

### `layoutSection`

Section divided into columns.

- Class: `DH\Adf\Node\Block\LayoutSection`
- Method: `layoutSection()`
- Goes in: [`bodiedSyncBlock`](#bodiedsyncblock), [`doc`](#doc)
- Contains: [`layoutColumn`](#layoutcolumn)
- Marks: [`breakout`](#breakout)

### `mediaGroup`

Group of media. [Atlassian documentation](https://developer.atlassian.com/cloud/jira/platform/apis/document/nodes/mediaGroup)

- Class: `DH\Adf\Node\Block\MediaGroup`
- Method: `mediaGroup()`
- Goes in: [`blockquote`](#blockquote), [`bodiedExtension`](#bodiedextension), [`bodiedSyncBlock`](#bodiedsyncblock), [`doc`](#doc), [`expand`](#expand), [`layoutColumn`](#layoutcolumn), [`nestedExpand`](#nestedexpand), [`panel`](#panel), [`tableCell`](#tablecell), [`tableHeader`](#tableheader)
- Contains: [`media`](#media)

### `mediaSingle`

Single media, with its layout and its caption. [Atlassian documentation](https://developer.atlassian.com/cloud/jira/platform/apis/document/nodes/mediaSingle)

- Class: `DH\Adf\Node\Block\MediaSingle`
- Method: `mediaSingle()`
- Goes in: [`blockquote`](#blockquote), [`bodiedExtension`](#bodiedextension), [`bodiedSyncBlock`](#bodiedsyncblock), [`doc`](#doc), [`expand`](#expand), [`layoutColumn`](#layoutcolumn), [`listItem`](#listitem), [`nestedExpand`](#nestedexpand), [`panel`](#panel), [`tableCell`](#tablecell), [`tableHeader`](#tableheader)
- Contains: [`caption`](#caption), [`media`](#media)
- Marks: [`link`](#link)

| Argument | Type | Default | Description |
|---|---|---|---|
| `$layout` | `null\|MediaLayout\|string` | `null` | Layout of the media |
| `$width` | `null\|float\|int` | `null` | Width of the media, in the unit of `widthType` |
| `$widthType` | `null\|MediaWidthType\|string` | `null` | Unit of the width, a percentage by default |

### `orderedList`

Numbered list. [Atlassian documentation](https://developer.atlassian.com/cloud/jira/platform/apis/document/nodes/orderedList)

- Class: `DH\Adf\Node\Block\OrderedList`
- Method: `orderedList()`
- Goes in: [`blockquote`](#blockquote), [`bodiedExtension`](#bodiedextension), [`bodiedSyncBlock`](#bodiedsyncblock), [`doc`](#doc), [`expand`](#expand), [`layoutColumn`](#layoutcolumn), [`listItem`](#listitem), [`nestedExpand`](#nestedexpand), [`panel`](#panel), [`tableCell`](#tablecell), [`tableHeader`](#tableheader)
- Contains: [`listItem`](#listitem)

| Argument | Type | Default | Description |
|---|---|---|---|
| `$order` | `null\|int` | `null` | Number of the first item |

### `panel`

Panel that highlights a content. [Atlassian documentation](https://developer.atlassian.com/cloud/jira/platform/apis/document/nodes/panel)

- Class: `DH\Adf\Node\Block\Panel`
- Method: `panel()`
- Goes in: [`bodiedExtension`](#bodiedextension), [`bodiedSyncBlock`](#bodiedsyncblock), [`doc`](#doc), [`expand`](#expand), [`layoutColumn`](#layoutcolumn), [`nestedExpand`](#nestedexpand), [`tableCell`](#tablecell), [`tableHeader`](#tableheader)
- Contains: [`blockCard`](#blockcard), [`bulletList`](#bulletlist), [`codeBlock`](#codeblock), [`decisionList`](#decisionlist), [`extension`](#extension), [`heading`](#heading), [`mediaGroup`](#mediagroup), [`mediaSingle`](#mediasingle), [`orderedList`](#orderedlist), [`paragraph`](#paragraph), [`rule`](#rule), [`taskList`](#tasklist)

| Argument | Type | Default | Description |
|---|---|---|---|
| `$panelType` | `PanelType\|string` | `PanelType::Info` | Type of the panel |
| `$panelIcon` | `null\|string` | `null` | Short name of the emoji of a custom panel, such as `:tada:` |
| `$panelIconId` | `null\|string` | `null` | Identifier of this emoji |
| `$panelIconText` | `null\|string` | `null` | Unicode text of this emoji |
| `$panelColor` | `null\|string` | `null` | Background color of a custom panel, such as `#deebff` |

### `paragraph`

Paragraph. [Atlassian documentation](https://developer.atlassian.com/cloud/jira/platform/apis/document/nodes/paragraph)

- Class: `DH\Adf\Node\Block\Paragraph`
- Method: `paragraph()`
- Goes in: [`blockquote`](#blockquote), [`blockTaskItem`](#blocktaskitem), [`bodiedExtension`](#bodiedextension), [`bodiedSyncBlock`](#bodiedsyncblock), [`doc`](#doc), [`expand`](#expand), [`layoutColumn`](#layoutcolumn), [`listItem`](#listitem), [`nestedExpand`](#nestedexpand), [`panel`](#panel), [`tableCell`](#tablecell), [`tableHeader`](#tableheader)
- Contains: the [inline nodes](#inline-nodes)
- Marks: [`alignment`](#alignment), [`fontSize`](#fontsize), [`indentation`](#indentation)

### `rule`

Horizontal rule. [Atlassian documentation](https://developer.atlassian.com/cloud/jira/platform/apis/document/nodes/rule)

- Class: `DH\Adf\Node\Block\Rule`
- Method: `rule()`
- Goes in: [`bodiedExtension`](#bodiedextension), [`bodiedSyncBlock`](#bodiedsyncblock), [`doc`](#doc), [`expand`](#expand), [`layoutColumn`](#layoutcolumn), [`nestedExpand`](#nestedexpand), [`panel`](#panel), [`tableCell`](#tablecell), [`tableHeader`](#tableheader)

### `syncBlock`

Content synchronized from another document.

- Class: `DH\Adf\Node\Block\SyncBlock`
- Method: `syncBlock()`
- Goes in: [`doc`](#doc)
- Marks: [`breakout`](#breakout)

| Argument | Type | Default | Description |
|---|---|---|---|
| `$resourceId` | `string` |  | Identifier of the synchronized content |
| `$localId` | `null\|string` | `null` | Identifier of the node in the document |

### `table`

Table. [Atlassian documentation](https://developer.atlassian.com/cloud/jira/platform/apis/document/nodes/table)

- Class: `DH\Adf\Node\Block\Table`
- Method: `table()`
- Goes in: [`bodiedExtension`](#bodiedextension), [`bodiedSyncBlock`](#bodiedsyncblock), [`doc`](#doc), [`expand`](#expand), [`layoutColumn`](#layoutcolumn)
- Contains: [`tableRow`](#tablerow)
- Marks: [`fragment`](#fragment)

| Argument | Type | Default | Description |
|---|---|---|---|
| `$layout` | `null\|string\|TableLayout` | `null` | Layout of the table |
| `$isNumberColumnEnabled` | `null\|bool` | `null` | Whether the rows are numbered |
| `$width` | `null\|float\|int` | `null` | Width of the table, in pixels |
| `$localId` | `null\|string` | `null` | Identifier of the node in the document |
| `$displayMode` | `null\|string\|TableDisplayMode` | `null` | Whether the columns shrink on a narrow screen |

### `taskList`

List of tasks.

- Class: `DH\Adf\Node\Block\TaskList`
- Method: `taskList()`
- Goes in: [`bodiedExtension`](#bodiedextension), [`bodiedSyncBlock`](#bodiedsyncblock), [`doc`](#doc), [`expand`](#expand), [`layoutColumn`](#layoutcolumn), [`listItem`](#listitem), [`nestedExpand`](#nestedexpand), [`panel`](#panel), [`tableCell`](#tablecell), [`tableHeader`](#tableheader), [`taskList`](#tasklist)
- Contains: [`blockTaskItem`](#blocktaskitem), [`taskItem`](#taskitem), [`taskList`](#tasklist)

| Argument | Type | Default | Description |
|---|---|---|---|
| `$localId` | `null\|string` | `null` | Identifier of the node in the document |
<!-- /reference -->

## Children

<!-- reference:nodes Child -->

### `blockTaskItem`

Task made of paragraphs.

- Class: `DH\Adf\Node\Child\BlockTaskItem`
- Method: `blockItem()`
- Goes in: [`taskList`](#tasklist)
- Contains: [`extension`](#extension), [`paragraph`](#paragraph)

| Argument | Type | Default | Description |
|---|---|---|---|
| `$state` | `bool\|string\|TaskState` | `TaskState::Todo` | State of the task; `true` for a task to do |
| `$localId` | `null\|string` | `null` | Identifier of the node in the document |

### `caption`

Caption of a single media.

- Class: `DH\Adf\Node\Child\Caption`
- Method: `caption()`
- Goes in: [`mediaSingle`](#mediasingle)
- Contains: [`date`](#date), [`emoji`](#emoji), [`hardBreak`](#hardbreak), [`inlineCard`](#inlinecard), [`mention`](#mention), [`placeholder`](#placeholder), [`status`](#status), [`text`](#text)

### `decisionItem`

Decision.

- Class: `DH\Adf\Node\Child\DecisionItem`
- Method: `item()`
- Goes in: [`decisionList`](#decisionlist)
- Contains: the [inline nodes](#inline-nodes)

| Argument | Type | Default | Description |
|---|---|---|---|
| `$state` | `string` | `'DECIDED'` | State of the decision |
| `$localId` | `null\|string` | `null` | Identifier of the node in the document |

### `layoutColumn`

Column of a section.

- Class: `DH\Adf\Node\Child\LayoutColumn`
- Method: `column()`
- Goes in: [`layoutSection`](#layoutsection)
- Contains: [`blockCard`](#blockcard), [`blockquote`](#blockquote), [`bodiedExtension`](#bodiedextension), [`bulletList`](#bulletlist), [`codeBlock`](#codeblock), [`decisionList`](#decisionlist), [`embedCard`](#embedcard), [`expand`](#expand), [`extension`](#extension), [`heading`](#heading), [`mediaGroup`](#mediagroup), [`mediaSingle`](#mediasingle), [`orderedList`](#orderedlist), [`panel`](#panel), [`paragraph`](#paragraph), [`rule`](#rule), [`table`](#table), [`taskList`](#tasklist)

| Argument | Type | Default | Description |
|---|---|---|---|
| `$width` | `float\|int` |  | Width of the column, as a percentage |
| `$valign` | `null\|string\|VerticalAlignment` | `null` | Vertical alignment of the content |

### `listItem`

Item of a bullet list or of a numbered list. [Atlassian documentation](https://developer.atlassian.com/cloud/jira/platform/apis/document/nodes/listItem)

- Class: `DH\Adf\Node\Child\ListItem`
- Method: `item()`
- Goes in: [`bulletList`](#bulletlist), [`orderedList`](#orderedlist)
- Contains: [`bulletList`](#bulletlist), [`codeBlock`](#codeblock), [`extension`](#extension), [`mediaSingle`](#mediasingle), [`orderedList`](#orderedlist), [`paragraph`](#paragraph), [`taskList`](#tasklist)

### `media`

Image, video or file. [Atlassian documentation](https://developer.atlassian.com/cloud/jira/platform/apis/document/nodes/media)

- Class: `DH\Adf\Node\Child\Media`
- Method: `media()`, `externalMedia()`
- Goes in: [`mediaGroup`](#mediagroup), [`mediaSingle`](#mediasingle)
- Marks: [`annotation`](#annotation), [`border`](#border), [`dataConsumer`](#dataconsumer), [`link`](#link)

| Argument | Type | Default | Description |
|---|---|---|---|
| `$id` | `null\|string` | `null` | Identifier of the media in the Atlassian Media Services |
| `$mediaType` | `MediaType\|string` | `MediaType::File` | Type of the media |
| `$collection` | `null\|string` | `null` | Collection of the media |
| `$width` | `null\|float\|int` | `null` | Width of the media, in pixels |
| `$height` | `null\|float\|int` | `null` | Height of the media, in pixels |
| `$occurrenceKey` | `null\|string` | `null` | Key of the media in its collection |
| `$alt` | `null\|string` | `null` | Alternative text |
| `$url` | `null\|string` | `null` | URL of an external media |

### `nestedExpand`

Content the reader unfolds, in a table cell or in an expand. [Atlassian documentation](https://developer.atlassian.com/cloud/jira/platform/apis/document/nodes/nestedExpand)

- Class: `DH\Adf\Node\Child\NestedExpand`
- Method: `nestedExpand()`
- Goes in: [`expand`](#expand), [`tableCell`](#tablecell), [`tableHeader`](#tableheader)
- Contains: [`blockquote`](#blockquote), [`bulletList`](#bulletlist), [`codeBlock`](#codeblock), [`decisionList`](#decisionlist), [`extension`](#extension), [`heading`](#heading), [`mediaGroup`](#mediagroup), [`mediaSingle`](#mediasingle), [`orderedList`](#orderedlist), [`panel`](#panel), [`paragraph`](#paragraph), [`rule`](#rule), [`taskList`](#tasklist)

| Argument | Type | Default | Description |
|---|---|---|---|
| `$title` | `null\|string` | `null` | Title, always visible |

### `tableCell`

Cell of a table. [Atlassian documentation](https://developer.atlassian.com/cloud/jira/platform/apis/document/nodes/table_cell)

- Class: `DH\Adf\Node\Child\TableCell`
- Method: `cell()`
- Goes in: [`tableRow`](#tablerow)
- Contains: [`blockCard`](#blockcard), [`blockquote`](#blockquote), [`bulletList`](#bulletlist), [`codeBlock`](#codeblock), [`decisionList`](#decisionlist), [`embedCard`](#embedcard), [`extension`](#extension), [`heading`](#heading), [`mediaGroup`](#mediagroup), [`mediaSingle`](#mediasingle), [`nestedExpand`](#nestedexpand), [`orderedList`](#orderedlist), [`panel`](#panel), [`paragraph`](#paragraph), [`rule`](#rule), [`taskList`](#tasklist)

| Argument | Type | Default | Description |
|---|---|---|---|
| `$background` | `null\|string` | `null` | Background color, such as `#deebff` |
| `$colspan` | `null\|int` | `null` | Number of columns the cell spans |
| `$rowspan` | `null\|int` | `null` | Number of rows the cell spans |
| `$colwidth` | `null\|list<float\|int>` | `null` | Width of each spanned column, in pixels |
| `$valign` | `null\|string\|VerticalAlignment` | `null` | Vertical alignment of the content |

### `tableHeader`

Header cell of a table. [Atlassian documentation](https://developer.atlassian.com/cloud/jira/platform/apis/document/nodes/table_header)

- Class: `DH\Adf\Node\Child\TableHeader`
- Method: `header()`
- Goes in: [`tableRow`](#tablerow)
- Contains: [`blockCard`](#blockcard), [`blockquote`](#blockquote), [`bulletList`](#bulletlist), [`codeBlock`](#codeblock), [`decisionList`](#decisionlist), [`embedCard`](#embedcard), [`extension`](#extension), [`heading`](#heading), [`mediaGroup`](#mediagroup), [`mediaSingle`](#mediasingle), [`nestedExpand`](#nestedexpand), [`orderedList`](#orderedlist), [`panel`](#panel), [`paragraph`](#paragraph), [`rule`](#rule), [`taskList`](#tasklist)

| Argument | Type | Default | Description |
|---|---|---|---|
| `$background` | `null\|string` | `null` | Background color, such as `#deebff` |
| `$colspan` | `null\|int` | `null` | Number of columns the cell spans |
| `$rowspan` | `null\|int` | `null` | Number of rows the cell spans |
| `$colwidth` | `null\|list<float\|int>` | `null` | Width of each spanned column, in pixels |
| `$valign` | `null\|string\|VerticalAlignment` | `null` | Vertical alignment of the content |

### `tableRow`

Row of a table. [Atlassian documentation](https://developer.atlassian.com/cloud/jira/platform/apis/document/nodes/table_row)

- Class: `DH\Adf\Node\Child\TableRow`
- Method: `row()`
- Goes in: [`table`](#table)
- Contains: [`tableCell`](#tablecell), [`tableHeader`](#tableheader)

### `taskItem`

Task.

- Class: `DH\Adf\Node\Child\TaskItem`
- Method: `item()`
- Goes in: [`taskList`](#tasklist)
- Contains: the [inline nodes](#inline-nodes)

| Argument | Type | Default | Description |
|---|---|---|---|
| `$state` | `bool\|string\|TaskState` | `TaskState::Todo` | State of the task; `true` for a task to do |
| `$localId` | `null\|string` | `null` | Identifier of the node in the document |
<!-- /reference -->

## Inline nodes

<!-- reference:nodes Inline -->

### `date`

Date. [Atlassian documentation](https://developer.atlassian.com/cloud/jira/platform/apis/document/nodes/date)

- Class: `DH\Adf\Node\Inline\Date`
- Method: `date()`
- Goes in: [`caption`](#caption), [`decisionItem`](#decisionitem), [`heading`](#heading), [`paragraph`](#paragraph), [`taskItem`](#taskitem)

| Argument | Type | Default | Description |
|---|---|---|---|
| `$date` | `\DateTimeInterface\|int\|string` |  | Date (its time is left out), or timestamp in milliseconds of midnight UTC |

### `emoji`

Emoji. [Atlassian documentation](https://developer.atlassian.com/cloud/jira/platform/apis/document/nodes/emoji)

- Class: `DH\Adf\Node\Inline\Emoji`
- Method: `emoji()`
- Goes in: [`caption`](#caption), [`decisionItem`](#decisionitem), [`heading`](#heading), [`paragraph`](#paragraph), [`taskItem`](#taskitem)

| Argument | Type | Default | Description |
|---|---|---|---|
| `$shortName` | `string` |  | Short name, such as `:tada:` or `tada` |
| `$id` | `null\|string` | `null` | Identifier of the emoji |
| `$text` | `null\|string` | `null` | Unicode text of the emoji |

### `hardBreak`

Line break. [Atlassian documentation](https://developer.atlassian.com/cloud/jira/platform/apis/document/nodes/hardBreak)

- Class: `DH\Adf\Node\Inline\Hardbreak`
- Method: `break()`
- Goes in: [`caption`](#caption), [`decisionItem`](#decisionitem), [`heading`](#heading), [`paragraph`](#paragraph), [`taskItem`](#taskitem)

| Argument | Type | Default | Description |
|---|---|---|---|
| `$text` | `null\|string` | `null` | A line feed |

### `inlineCard`

Link displayed with the title of its page. [Atlassian documentation](https://developer.atlassian.com/cloud/jira/platform/apis/document/nodes/inlineCard)

- Class: `DH\Adf\Node\Inline\InlineCard`
- Method: `inlineCard()`
- Goes in: [`caption`](#caption), [`decisionItem`](#decisionitem), [`heading`](#heading), [`paragraph`](#paragraph), [`taskItem`](#taskitem)

| Argument | Type | Default | Description |
|---|---|---|---|
| `$url` | `null\|string` | `null` | URL of the linked page |
| `$data` | `mixed` | `null` | JSON-LD data of the linked page, when there is no URL |

### `inlineExtension`

Extension (macro) inside a text.

- Class: `DH\Adf\Node\Inline\InlineExtension`
- Method: `inlineExtension()`
- Goes in: [`decisionItem`](#decisionitem), [`heading`](#heading), [`paragraph`](#paragraph), [`taskItem`](#taskitem)
- Marks: [`dataConsumer`](#dataconsumer), [`fragment`](#fragment)

| Argument | Type | Default | Description |
|---|---|---|---|
| `$extensionType` | `string` |  | Type of the extension, such as `com.atlassian.confluence.macro.core` |
| `$extensionKey` | `string` |  | Key of the extension, such as `status` |
| `$parameters` | `mixed` | `null` | Parameters of the extension |
| `$text` | `null\|string` | `null` | Text shown when the extension cannot be |

### `mediaInline`

File or image inside a text.

- Class: `DH\Adf\Node\Inline\MediaInline`
- Method: `mediaInline()`
- Goes in: [`decisionItem`](#decisionitem), [`heading`](#heading), [`paragraph`](#paragraph), [`taskItem`](#taskitem)
- Marks: [`annotation`](#annotation), [`border`](#border), [`dataConsumer`](#dataconsumer), [`link`](#link)

| Argument | Type | Default | Description |
|---|---|---|---|
| `$id` | `string` |  | Identifier of the media in the Atlassian Media Services |
| `$collection` | `string` |  | Collection of the media |
| `$mediaType` | `null\|MediaInlineType\|string` | `null` | Type of the media |
| `$alt` | `null\|string` | `null` | Alternative text |
| `$width` | `null\|float\|int` | `null` | Width of the media, in pixels |
| `$height` | `null\|float\|int` | `null` | Height of the media, in pixels |
| `$occurrenceKey` | `null\|string` | `null` | Key of the media in its collection |
| `$data` | `mixed` | `null` | Data of the media |

### `mention`

Mention of a user. [Atlassian documentation](https://developer.atlassian.com/cloud/jira/platform/apis/document/nodes/mention)

- Class: `DH\Adf\Node\Inline\Mention`
- Method: `mention()`
- Goes in: [`caption`](#caption), [`decisionItem`](#decisionitem), [`heading`](#heading), [`paragraph`](#paragraph), [`taskItem`](#taskitem)

| Argument | Type | Default | Description |
|---|---|---|---|
| `$id` | `string` |  | Identifier of the user (Atlassian account ID) |
| `$text` | `null\|string` | `null` | Name of the user, with its `@` |
| `$accessLevel` | `null\|string` | `null` | Access of the user to the document: `NONE`, `SITE`, `APPLICATION` or `CONTAINER` |
| `$userType` | `null\|string\|UserType` | `null` | Type of the user |

### `placeholder`

Hint shown in the editor until a text replaces it.

- Class: `DH\Adf\Node\Inline\Placeholder`
- Method: `placeholder()`
- Goes in: [`caption`](#caption), [`decisionItem`](#decisionitem), [`heading`](#heading), [`paragraph`](#paragraph), [`taskItem`](#taskitem)

| Argument | Type | Default | Description |
|---|---|---|---|
| `$text` | `string` |  | Hint |

### `status`

Colored label. [Atlassian documentation](https://developer.atlassian.com/cloud/jira/platform/apis/document/nodes/status)

- Class: `DH\Adf\Node\Inline\Status`
- Method: `status()`
- Goes in: [`caption`](#caption), [`decisionItem`](#decisionitem), [`heading`](#heading), [`paragraph`](#paragraph), [`taskItem`](#taskitem)

| Argument | Type | Default | Description |
|---|---|---|---|
| `$text` | `string` |  | Label |
| `$color` | `StatusColor\|string` | `StatusColor::Neutral` | Named color, or `#rrggbb` |
| `$localId` | `null\|string` | `null` | Identifier of the node in the document |
| `$style` | `null\|string` | `null` | Style of the label |

### `text`

Text, with its marks. [Atlassian documentation](https://developer.atlassian.com/cloud/jira/platform/apis/document/nodes/text)

- Class: `DH\Adf\Node\Inline\Text`
- Method: `text()`, `strong()`, `em()`, `underline()`, `strike()`, `code()`, `sub()`, `sup()`, `color()`, `backgroundColor()`, `link()`
- Goes in: [`caption`](#caption), [`codeBlock`](#codeblock), [`decisionItem`](#decisionitem), [`heading`](#heading), [`paragraph`](#paragraph), [`taskItem`](#taskitem)
- Marks: [`annotation`](#annotation), [`backgroundColor`](#backgroundcolor), [`code`](#code), [`em`](#em), [`link`](#link), [`strike`](#strike), [`strong`](#strong), [`subsup`](#subsup), [`textColor`](#textcolor), [`underline`](#underline)

| Argument | Type | Default | Description |
|---|---|---|---|
| `$text` | `string` |  | Text, which cannot be empty in a valid document |
| `...$marks` | `MarkNode` |  | Marks of the text |
<!-- /reference -->

## Marks

<!-- reference:marks -->

### `alignment`

Alignment of a paragraph or of a heading.

- Class: `DH\Adf\Node\Mark\Alignment`
- Goes on: [`heading`](#heading), [`paragraph`](#paragraph)

| Argument | Type | Default | Description |
|---|---|---|---|
| `$align` | `AlignmentValue\|string` |  | Alignment |

### `annotation`

Inline comment.

- Class: `DH\Adf\Node\Mark\Annotation`
- Goes on: [`media`](#media), [`mediaInline`](#mediainline), [`text`](#text)

| Argument | Type | Default | Description |
|---|---|---|---|
| `$id` | `string` |  | Identifier of the comment |
| `$annotationType` | `string` | `'inlineComment'` | Type of the annotation |

### `backgroundColor`

Highlighted text. [Atlassian documentation](https://developer.atlassian.com/cloud/jira/platform/apis/document/marks/backgroundColor)

- Class: `DH\Adf\Node\Mark\BackgroundColor`
- Goes on: [`text`](#text)

| Argument | Type | Default | Description |
|---|---|---|---|
| `$color` | `string` |  | Color, such as `#fedec8` |

### `border`

Border of a media. [Atlassian documentation](https://developer.atlassian.com/cloud/jira/platform/apis/document/marks/border)

- Class: `DH\Adf\Node\Mark\Border`
- Goes on: [`media`](#media), [`mediaInline`](#mediainline)

| Argument | Type | Default | Description |
|---|---|---|---|
| `$size` | `int` |  | Width of the border, from 1 to 3 |
| `$color` | `string` |  | Color, such as `#091e4224` |

### `breakout`

Block that goes beyond the width of the text.

- Class: `DH\Adf\Node\Mark\Breakout`
- Goes on: [`bodiedSyncBlock`](#bodiedsyncblock), [`codeBlock`](#codeblock), [`expand`](#expand), [`layoutSection`](#layoutsection), [`syncBlock`](#syncblock)

| Argument | Type | Default | Description |
|---|---|---|---|
| `$mode` | `BreakoutMode\|string` |  | Width of the block |
| `$width` | `null\|float\|int` | `null` | Width of the block, in pixels |

### `code`

Inline code. [Atlassian documentation](https://developer.atlassian.com/cloud/jira/platform/apis/document/marks/code)

- Class: `DH\Adf\Node\Mark\Code`
- Goes on: [`text`](#text)

### `dataConsumer`

Extension that reads the data of other nodes.

- Class: `DH\Adf\Node\Mark\DataConsumer`
- Goes on: [`bodiedExtension`](#bodiedextension), [`extension`](#extension), [`inlineExtension`](#inlineextension), [`media`](#media), [`mediaInline`](#mediainline)

| Argument | Type | Default | Description |
|---|---|---|---|
| `$sources` | `list<string>` |  | Local IDs of the nodes |

### `em`

Emphasis (italic). [Atlassian documentation](https://developer.atlassian.com/cloud/jira/platform/apis/document/marks/em)

- Class: `DH\Adf\Node\Mark\Em`
- Goes on: [`text`](#text)

### `fontSize`

Size of the text of a paragraph.

- Class: `DH\Adf\Node\Mark\FontSize`
- Goes on: [`paragraph`](#paragraph)

| Argument | Type | Default | Description |
|---|---|---|---|
| `$fontSize` | `string` | `'small'` | Size: `small` |

### `fragment`

Name of a node, for the extensions that read its data.

- Class: `DH\Adf\Node\Mark\Fragment`
- Goes on: [`bodiedExtension`](#bodiedextension), [`extension`](#extension), [`inlineExtension`](#inlineextension), [`table`](#table)

| Argument | Type | Default | Description |
|---|---|---|---|
| `$localId` | `string` |  | Identifier of the fragment |
| `$name` | `null\|string` | `null` | Name of the fragment |

### `indentation`

Indentation of a paragraph or of a heading.

- Class: `DH\Adf\Node\Mark\Indentation`
- Goes on: [`heading`](#heading), [`paragraph`](#paragraph)

| Argument | Type | Default | Description |
|---|---|---|---|
| `$level` | `int` |  | Level, from 1 to 6 |

### `link`

Link. [Atlassian documentation](https://developer.atlassian.com/cloud/jira/platform/apis/document/marks/link)

- Class: `DH\Adf\Node\Mark\Link`
- Goes on: [`media`](#media), [`mediaInline`](#mediainline), [`mediaSingle`](#mediasingle), [`text`](#text)

| Argument | Type | Default | Description |
|---|---|---|---|
| `$href` | `string` |  | URL |
| `$title` | `null\|string` | `null` | Title |
| `$id` | `null\|string` | `null` | Identifier of the linked media |
| `$collection` | `null\|string` | `null` | Collection of the linked media |
| `$occurrenceKey` | `null\|string` | `null` | Key of the linked media in its collection |

### `strike`

Strikethrough. [Atlassian documentation](https://developer.atlassian.com/cloud/jira/platform/apis/document/marks/strike)

- Class: `DH\Adf\Node\Mark\Strike`
- Goes on: [`text`](#text)

### `strong`

Strong (bold). [Atlassian documentation](https://developer.atlassian.com/cloud/jira/platform/apis/document/marks/strong)

- Class: `DH\Adf\Node\Mark\Strong`
- Goes on: [`text`](#text)

### `subsup`

Subscript or superscript. [Atlassian documentation](https://developer.atlassian.com/cloud/jira/platform/apis/document/marks/subsup)

- Class: `DH\Adf\Node\Mark\Subsup`
- Goes on: [`text`](#text)

| Argument | Type | Default | Description |
|---|---|---|---|
| `$subType` | `string\|SubsupType` | `SubsupType::Sup` | Subscript or superscript |

### `textColor`

Color of a text. [Atlassian documentation](https://developer.atlassian.com/cloud/jira/platform/apis/document/marks/textColor)

- Class: `DH\Adf\Node\Mark\TextColor`
- Goes on: [`text`](#text)

| Argument | Type | Default | Description |
|---|---|---|---|
| `$color` | `string` |  | Color, such as `#ff5630` |

### `underline`

Underline. [Atlassian documentation](https://developer.atlassian.com/cloud/jira/platform/apis/document/marks/underline)

- Class: `DH\Adf\Node\Mark\Underline`
- Goes on: [`text`](#text)
<!-- /reference -->

## Enums

In the namespace `DH\Adf\Enum`:

<!-- reference:enums -->
| Enum | Cases |
|---|---|
| `Alignment` | `Center` (`center`), `End` (`end`) |
| `BreakoutMode` | `Wide` (`wide`), `FullWidth` (`full-width`) |
| `CardLayout` | `Wide` (`wide`), `FullWidth` (`full-width`), `Center` (`center`), `WrapRight` (`wrap-right`), `WrapLeft` (`wrap-left`), `AlignEnd` (`align-end`), `AlignStart` (`align-start`) |
| `ExtensionLayout` | `Wide` (`wide`), `FullWidth` (`full-width`), `Default` (`default`) |
| `MediaInlineType` | `Link` (`link`), `File` (`file`), `Image` (`image`) |
| `MediaLayout` | `Wide` (`wide`), `FullWidth` (`full-width`), `Center` (`center`), `WrapRight` (`wrap-right`), `WrapLeft` (`wrap-left`), `AlignEnd` (`align-end`), `AlignStart` (`align-start`) |
| `MediaType` | `Link` (`link`), `File` (`file`), `External` (`external`) |
| `MediaWidthType` | `Percentage` (`percentage`), `Pixel` (`pixel`) |
| `PanelType` | `Info` (`info`), `Note` (`note`), `Tip` (`tip`), `Warning` (`warning`), `Error` (`error`), `Success` (`success`), `Custom` (`custom`) |
| `StatusColor` | `Neutral` (`neutral`), `Purple` (`purple`), `Blue` (`blue`), `Red` (`red`), `Yellow` (`yellow`), `Green` (`green`) |
| `SubsupType` | `Sub` (`sub`), `Sup` (`sup`) |
| `TableDisplayMode` | `Default` (`default`), `Fixed` (`fixed`) |
| `TableLayout` | `Wide` (`wide`), `FullWidth` (`full-width`), `Center` (`center`), `AlignEnd` (`align-end`), `AlignStart` (`align-start`), `Default` (`default`) |
| `TaskState` | `Todo` (`TODO`), `Done` (`DONE`) |
| `UserType` | `Default` (`DEFAULT`), `Special` (`SPECIAL`), `App` (`APP`) |
| `VerticalAlignment` | `Top` (`top`), `Middle` (`middle`), `Bottom` (`bottom`) |
<!-- /reference -->
