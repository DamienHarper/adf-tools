<?php

declare(strict_types=1);

namespace DH\Adf\Splitter;

use DH\Adf\Node\Block\Document;
use DH\Adf\Node\Block\Heading;

/**
 * Part of a document: what follows a heading.
 */
final readonly class Section
{
    /**
     * @param list<string> $titles   texts of the headings the section is under, its own one last; empty before the first heading
     * @param null|Heading $heading  heading of the section, in the original document
     * @param Document     $document content of the section, without its heading
     * @param int          $part     number of the part, from 1, when the section is too long for a single one
     */
    public function __construct(
        public array $titles,
        public ?Heading $heading,
        public Document $document,
        public int $part = 1,
    ) {}
}
