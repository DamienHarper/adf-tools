<?php

declare(strict_types=1);

namespace DH\Adf\Node\Block;

use DH\Adf\Builder\BlockCardBuilder;
use DH\Adf\Builder\BlockquoteBuilder;
use DH\Adf\Builder\BodiedExtensionBuilder;
use DH\Adf\Builder\BodiedSyncBlockBuilder;
use DH\Adf\Builder\BulletListBuilder;
use DH\Adf\Builder\CodeBlockBuilder;
use DH\Adf\Builder\DecisionListBuilder;
use DH\Adf\Builder\EmbedCardBuilder;
use DH\Adf\Builder\ExpandBuilder;
use DH\Adf\Builder\ExtensionBuilder;
use DH\Adf\Builder\HeadingBuilder;
use DH\Adf\Builder\LayoutSectionBuilder;
use DH\Adf\Builder\MediaGroupBuilder;
use DH\Adf\Builder\MediaSingleBuilder;
use DH\Adf\Builder\OrderedListBuilder;
use DH\Adf\Builder\PanelBuilder;
use DH\Adf\Builder\ParagraphBuilder;
use DH\Adf\Builder\RuleBuilder;
use DH\Adf\Builder\SyncBlockBuilder;
use DH\Adf\Builder\TableBuilder;
use DH\Adf\Builder\TaskListBuilder;
use DH\Adf\Node\Attributes;
use DH\Adf\Node\BlockNode;
use DH\Adf\Node\Node;

/**
 * Root of a document.
 *
 * @extends BlockNode<never>
 *
 * @see https://developer.atlassian.com/cloud/jira/platform/apis/document/structure/#root-block-node
 */
final class Document extends BlockNode
{
    use BlockCardBuilder;
    use BlockquoteBuilder;
    use BodiedExtensionBuilder;
    use BodiedSyncBlockBuilder;
    use BulletListBuilder;
    use CodeBlockBuilder;
    use DecisionListBuilder;
    use EmbedCardBuilder;
    use ExpandBuilder;
    use ExtensionBuilder;
    use HeadingBuilder;
    use LayoutSectionBuilder;
    use MediaGroupBuilder;
    use MediaSingleBuilder;
    use OrderedListBuilder;
    use PanelBuilder;
    use ParagraphBuilder;
    use RuleBuilder;
    use SyncBlockBuilder;
    use TableBuilder;
    use TaskListBuilder;

    public const string TYPE = 'doc';

    protected const array ALLOWED_CONTENT = [
        BlockCard::class,
        Blockquote::class,
        BodiedExtension::class,
        BodiedSyncBlock::class,
        BulletList::class,
        CodeBlock::class,
        DecisionList::class,
        EmbedCard::class,
        Expand::class,
        Extension::class,
        Heading::class,
        LayoutSection::class,
        MediaGroup::class,
        MediaSingle::class,
        OrderedList::class,
        Panel::class,
        Paragraph::class,
        Rule::class,
        SyncBlock::class,
        Table::class,
        TaskList::class,
    ];

    protected const bool HAS_LOCAL_ID = false;

    /**
     * Loads a document from its JSON form.
     *
     * Prefer it to `load(json_decode($json, true))`, which turns the empty objects of the attributes into lists.
     *
     * @param bool $strict Whether an element unknown to this library, or not valid, throws an exception. Otherwise, it is
     *                     kept as is.
     *
     * @throws \InvalidArgumentException when the JSON is not a document
     * @throws \JsonException            when the JSON is not valid
     */
    public static function fromJson(string $json, bool $strict = false): self
    {
        $data = self::toArray(json_decode($json, false, 512, JSON_THROW_ON_ERROR));

        if (!\is_array($data)) {
            throw new \InvalidArgumentException('An ADF document is a JSON object.');
        }

        return self::load($data, $strict);
    }

    #[\Override]
    public function jsonSerialize(): array
    {
        return ['version' => 1] + parent::jsonSerialize();
    }

    #[\Override]
    protected static function create(Attributes $attributes): static
    {
        return new self();
    }

    /**
     * Turns the objects into arrays, except the ones an array would not serialize back to an object.
     */
    private static function toArray(mixed $value): mixed
    {
        if (\is_array($value)) {
            return array_map(self::toArray(...), $value);
        }

        if (!$value instanceof \stdClass) {
            return $value;
        }

        $properties = array_map(self::toArray(...), get_object_vars($value));

        return array_is_list($properties) ? (object) $properties : $properties;
    }
}
