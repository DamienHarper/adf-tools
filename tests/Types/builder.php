<?php

declare(strict_types=1);

use DH\Adf\Node\Block\Document;

use function PHPStan\Testing\assertType;

// The builders keep the type of the parents, so that end() goes back to the right one: checked by PHPStan, never run.
$document = new Document();

assertType('DH\Adf\Node\Block\Paragraph<DH\Adf\Node\Block\Document>', $document->paragraph()->text('x'));
assertType(Document::class, $document->paragraph()->text('x')->end());

$cell = $document->table()->row()->cell();
assertType('DH\Adf\Node\Child\TableCell<DH\Adf\Node\Child\TableRow<DH\Adf\Node\Block\Table<DH\Adf\Node\Block\Document>>>', $cell);
assertType(Document::class, $cell->paragraph()->end()->end()->end()->end());

assertType(Document::class, $document->mediaSingle()->externalMedia('https://example.com/a.png')->end()->caption()->text('x')->end()->end());
assertType(Document::class, $document->taskList()->item()->text('x')->end()->taskList()->item()->end()->end()->end());
assertType(Document::class, $document->rule()->end());
assertType(Document::class, $document->blockCard('https://example.com'));
assertType(Document::class, Document::load([])->append());
