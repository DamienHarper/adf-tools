<?php

declare(strict_types=1);

namespace DH\Adf\Tests\Node\Block;

use DH\Adf\Node\Block\TaskList;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 *
 * @small
 */
final class TaskListTest extends TestCase
{
    public function testEmptyTaskList(): void
    {
        $doc = json_encode(new TaskList());

        self::assertJsonStringEqualsJsonString($doc, json_encode([
            'type' => 'taskList',
            'attrs' => ['localId' => ''],
            'content' => [],
        ]));
    }

    public function testTaskListKeepsStatesAndIds(): void
    {
        $data = [
            'type' => 'taskList',
            'attrs' => ['localId' => 'list'],
            'content' => [
                ['type' => 'taskItem', 'attrs' => ['localId' => 'a', 'state' => 'TODO'], 'content' => [['type' => 'text', 'text' => 'open']]],
                ['type' => 'taskItem', 'attrs' => ['localId' => 'b', 'state' => 'DONE'], 'content' => [
                    ['type' => 'text', 'text' => 'closed by '],
                    ['type' => 'mention', 'attrs' => ['id' => '123', 'text' => '@DarkVador']],
                ]],
                ['type' => 'taskList', 'attrs' => ['localId' => 'nested'], 'content' => []],
            ],
        ];

        self::assertSame($data, json_decode(TaskList::load($data)->toJson(), true));
    }

    public function testBuiltTaskList(): void
    {
        $doc = (new TaskList())
            ->item(true, 'a')
            ->text('open')
            ->end()
            ->item(false)
            ->end()
            ->toJson()
        ;

        self::assertJsonStringEqualsJsonString($doc, json_encode([
            'type' => 'taskList',
            'attrs' => ['localId' => ''],
            'content' => [
                ['type' => 'taskItem', 'attrs' => ['localId' => 'a', 'state' => 'TODO'], 'content' => [['type' => 'text', 'text' => 'open']]],
                ['type' => 'taskItem', 'attrs' => ['localId' => '', 'state' => 'DONE'], 'content' => []],
            ],
        ]));
    }

    public function testLocalIdOfABuiltList(): void
    {
        self::assertNull((new TaskList())->getLocalId());
        self::assertNull((new TaskList())->item(true)->getLocalId());
    }
}
