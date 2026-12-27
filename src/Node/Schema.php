<?php

declare(strict_types=1);

namespace DH\Adf\Node;

use DH\Adf\Node\Block\BlockCard;
use DH\Adf\Node\Block\Blockquote;
use DH\Adf\Node\Block\BodiedExtension;
use DH\Adf\Node\Block\BodiedSyncBlock;
use DH\Adf\Node\Block\BulletList;
use DH\Adf\Node\Block\CodeBlock;
use DH\Adf\Node\Block\DecisionList;
use DH\Adf\Node\Block\Document;
use DH\Adf\Node\Block\EmbedCard;
use DH\Adf\Node\Block\Expand;
use DH\Adf\Node\Block\Extension;
use DH\Adf\Node\Block\Heading;
use DH\Adf\Node\Block\LayoutSection;
use DH\Adf\Node\Block\MediaGroup;
use DH\Adf\Node\Block\MediaSingle;
use DH\Adf\Node\Block\OrderedList;
use DH\Adf\Node\Block\Panel;
use DH\Adf\Node\Block\Paragraph;
use DH\Adf\Node\Block\Rule;
use DH\Adf\Node\Block\SyncBlock;
use DH\Adf\Node\Block\Table;
use DH\Adf\Node\Block\TaskList;
use DH\Adf\Node\Child\BlockTaskItem;
use DH\Adf\Node\Child\Caption;
use DH\Adf\Node\Child\DecisionItem;
use DH\Adf\Node\Child\LayoutColumn;
use DH\Adf\Node\Child\ListItem;
use DH\Adf\Node\Child\Media;
use DH\Adf\Node\Child\NestedExpand;
use DH\Adf\Node\Child\TableCell;
use DH\Adf\Node\Child\TableHeader;
use DH\Adf\Node\Child\TableRow;
use DH\Adf\Node\Child\TaskItem;
use DH\Adf\Node\Inline\Date;
use DH\Adf\Node\Inline\Emoji;
use DH\Adf\Node\Inline\Hardbreak;
use DH\Adf\Node\Inline\InlineCard;
use DH\Adf\Node\Inline\InlineExtension;
use DH\Adf\Node\Inline\MediaInline;
use DH\Adf\Node\Inline\Mention;
use DH\Adf\Node\Inline\Placeholder;
use DH\Adf\Node\Inline\Status;
use DH\Adf\Node\Inline\Text;
use DH\Adf\Node\Mark\Alignment;
use DH\Adf\Node\Mark\Annotation;
use DH\Adf\Node\Mark\BackgroundColor;
use DH\Adf\Node\Mark\Border;
use DH\Adf\Node\Mark\Breakout;
use DH\Adf\Node\Mark\Code;
use DH\Adf\Node\Mark\DataConsumer;
use DH\Adf\Node\Mark\Em;
use DH\Adf\Node\Mark\FontSize;
use DH\Adf\Node\Mark\Fragment;
use DH\Adf\Node\Mark\Indentation;
use DH\Adf\Node\Mark\Link;
use DH\Adf\Node\Mark\Strike;
use DH\Adf\Node\Mark\Strong;
use DH\Adf\Node\Mark\Subsup;
use DH\Adf\Node\Mark\TextColor;
use DH\Adf\Node\Mark\Underline;

/**
 * Nodes and marks of the ADF schema.
 *
 * @see https://unpkg.com/@atlaskit/adf-schema/dist/json-schema/v1/full.json
 */
final class Schema
{
    /** @var array<string, class-string<Node>> */
    public const array NODES = [
        BlockCard::TYPE => BlockCard::class,
        Blockquote::TYPE => Blockquote::class,
        BlockTaskItem::TYPE => BlockTaskItem::class,
        BodiedExtension::TYPE => BodiedExtension::class,
        BodiedSyncBlock::TYPE => BodiedSyncBlock::class,
        BulletList::TYPE => BulletList::class,
        Caption::TYPE => Caption::class,
        CodeBlock::TYPE => CodeBlock::class,
        Date::TYPE => Date::class,
        DecisionItem::TYPE => DecisionItem::class,
        DecisionList::TYPE => DecisionList::class,
        Document::TYPE => Document::class,
        EmbedCard::TYPE => EmbedCard::class,
        Emoji::TYPE => Emoji::class,
        Expand::TYPE => Expand::class,
        Extension::TYPE => Extension::class,
        Hardbreak::TYPE => Hardbreak::class,
        Heading::TYPE => Heading::class,
        InlineCard::TYPE => InlineCard::class,
        InlineExtension::TYPE => InlineExtension::class,
        LayoutColumn::TYPE => LayoutColumn::class,
        LayoutSection::TYPE => LayoutSection::class,
        ListItem::TYPE => ListItem::class,
        Media::TYPE => Media::class,
        MediaGroup::TYPE => MediaGroup::class,
        MediaInline::TYPE => MediaInline::class,
        MediaSingle::TYPE => MediaSingle::class,
        Mention::TYPE => Mention::class,
        NestedExpand::TYPE => NestedExpand::class,
        OrderedList::TYPE => OrderedList::class,
        Panel::TYPE => Panel::class,
        Paragraph::TYPE => Paragraph::class,
        Placeholder::TYPE => Placeholder::class,
        Rule::TYPE => Rule::class,
        Status::TYPE => Status::class,
        SyncBlock::TYPE => SyncBlock::class,
        Table::TYPE => Table::class,
        TableCell::TYPE => TableCell::class,
        TableHeader::TYPE => TableHeader::class,
        TableRow::TYPE => TableRow::class,
        TaskItem::TYPE => TaskItem::class,
        TaskList::TYPE => TaskList::class,
        Text::TYPE => Text::class,
    ];

    /** @var array<string, class-string<MarkNode>> */
    public const array MARKS = [
        Alignment::TYPE => Alignment::class,
        Annotation::TYPE => Annotation::class,
        BackgroundColor::TYPE => BackgroundColor::class,
        Border::TYPE => Border::class,
        Breakout::TYPE => Breakout::class,
        Code::TYPE => Code::class,
        DataConsumer::TYPE => DataConsumer::class,
        Em::TYPE => Em::class,
        FontSize::TYPE => FontSize::class,
        Fragment::TYPE => Fragment::class,
        Indentation::TYPE => Indentation::class,
        Link::TYPE => Link::class,
        Strike::TYPE => Strike::class,
        Strong::TYPE => Strong::class,
        Subsup::TYPE => Subsup::class,
        TextColor::TYPE => TextColor::class,
        Underline::TYPE => Underline::class,
    ];
}
