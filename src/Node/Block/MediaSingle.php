<?php

declare(strict_types=1);

namespace DH\Adf\Node\Block;

use DH\Adf\Builder\CaptionBuilder;
use DH\Adf\Builder\MediaBuilder;
use DH\Adf\Enum\MediaLayout;
use DH\Adf\Enum\MediaWidthType;
use DH\Adf\Node\Attributes;
use DH\Adf\Node\BlockNode;
use DH\Adf\Node\Child\Caption;
use DH\Adf\Node\Child\Media;
use DH\Adf\Node\Mark\Link;
use DH\Adf\Node\Node;

/**
 * Single media, with its layout and its caption.
 *
 * @template-covariant TParent of Node = Node
 *
 * @extends BlockNode<TParent>
 *
 * @see https://developer.atlassian.com/cloud/jira/platform/apis/document/nodes/mediaSingle
 */
final class MediaSingle extends BlockNode
{
    use CaptionBuilder;
    use MediaBuilder;

    public const string TYPE = 'mediaSingle';

    protected const array ALLOWED_CONTENT = [
        Caption::class,
        Media::class,
    ];

    protected const array ALLOWED_MARKS = [
        Link::class,
    ];

    private readonly ?MediaLayout $layout;

    private readonly ?MediaWidthType $widthType;

    /**
     * @param null|MediaLayout|string    $layout    Layout of the media
     * @param null|float|int             $width     Width of the media, in the unit of `widthType`
     * @param null|MediaWidthType|string $widthType Unit of the width, a percentage by default
     */
    public function __construct(
        MediaLayout|string|null $layout = null,
        private readonly float|int|null $width = null,
        MediaWidthType|string|null $widthType = null,
    ) {
        $this->layout = self::toEnum(MediaLayout::class, $layout);
        $this->widthType = self::toEnum(MediaWidthType::class, $widthType);
    }

    public function getLayout(): ?MediaLayout
    {
        return $this->layout;
    }

    public function getWidth(): float|int|null
    {
        return $this->width;
    }

    public function getWidthType(): ?MediaWidthType
    {
        return $this->widthType;
    }

    #[\Override]
    protected function attributes(): array
    {
        return [
            'layout' => $this->layout,
            'width' => $this->width,
            'widthType' => $this->widthType,
        ];
    }

    #[\Override]
    protected static function create(Attributes $attributes): static
    {
        return new self(
            $attributes->string('layout'),
            $attributes->number('width'),
            $attributes->string('widthType'),
        );
    }
}
