<?php

declare(strict_types=1);

namespace DH\Adf\Importer;

use DH\Adf\Node\Block\Document;

interface ImporterInterface
{
    /**
     * Turns a content written in another format into a document.
     */
    public function import(string $content): Document;
}
