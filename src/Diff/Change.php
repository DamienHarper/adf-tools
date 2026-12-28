<?php

declare(strict_types=1);

namespace DH\Adf\Diff;

use DH\Adf\Node\Node;

/**
 * Block which is not the same in two versions of a document.
 */
final readonly class Change
{
    /**
     * @param null|Node $old node of the old version, null when it was added
     * @param null|Node $new node of the new version, null when it was removed
     */
    public function __construct(
        public ChangeType $type,
        public ?Node $old,
        public ?Node $new,
    ) {}
}
