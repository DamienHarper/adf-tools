<?php

declare(strict_types=1);

namespace DH\Adf\Builder;

use DH\Adf\Enum\StatusColor;
use DH\Adf\Enum\UserType;
use DH\Adf\Node\Inline\Date;
use DH\Adf\Node\Inline\Emoji;
use DH\Adf\Node\Inline\Hardbreak;
use DH\Adf\Node\Inline\InlineCard;
use DH\Adf\Node\Inline\Mention;
use DH\Adf\Node\Inline\Placeholder;
use DH\Adf\Node\Inline\Status;
use DH\Adf\Node\Node;

trait CaptionContentBuilder
{
    use MarkedTextBuilder;

    /**
     * Adds a mention of a user.
     *
     * @param string               $id          Identifier of the user (Atlassian account ID)
     * @param null|string          $text        Name of the user, with its `@`
     * @param null|string          $accessLevel Access of the user to the document: `NONE`, `SITE`, `APPLICATION` or `CONTAINER`
     * @param null|string|UserType $userType    Type of the user
     */
    public function mention(string $id, ?string $text = null, ?string $accessLevel = null, string|UserType|null $userType = null): static
    {
        return $this->append(new Mention($id, $text, $accessLevel, $userType));
    }

    /**
     * Adds an emoji.
     *
     * @param string      $shortName Short name, such as `:tada:` or `tada`
     * @param null|string $id        Identifier of the emoji
     * @param null|string $text      Unicode text of the emoji
     */
    public function emoji(string $shortName, ?string $id = null, ?string $text = null): static
    {
        return $this->append(new Emoji($shortName, $id, $text));
    }

    /**
     * Adds a date.
     *
     * @param \DateTimeInterface|int|string $date Date (its time is left out), or timestamp in milliseconds of midnight UTC
     */
    public function date(\DateTimeInterface|int|string $date): static
    {
        return $this->append(new Date($date));
    }

    /**
     * Adds a colored label.
     *
     * @param string             $text    Label
     * @param StatusColor|string $color   Named color, or `#rrggbb`
     * @param null|string        $localId Identifier of the node in the document
     * @param null|string        $style   Style of the label
     */
    public function status(string $text, StatusColor|string $color = StatusColor::Neutral, ?string $localId = null, ?string $style = null): static
    {
        return $this->append(new Status($text, $color, $localId, $style));
    }

    /**
     * Adds a link displayed with the title of its page.
     *
     * @param null|string $url  URL of the linked page
     * @param mixed       $data JSON-LD data of the linked page, when there is no URL
     */
    public function inlineCard(?string $url = null, mixed $data = null): static
    {
        return $this->append(new InlineCard($url, $data));
    }

    /**
     * Adds a line break.
     */
    public function break(): static
    {
        return $this->append(new Hardbreak());
    }

    /**
     * Adds a hint, shown in the editor until a text replaces it.
     *
     * @param string $text Hint
     */
    public function placeholder(string $text): static
    {
        return $this->append(new Placeholder($text));
    }

    abstract public function append(Node ...$nodes): static;
}
