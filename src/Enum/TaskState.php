<?php

declare(strict_types=1);

namespace DH\Adf\Enum;

/**
 * State of a task.
 */
enum TaskState: string
{
    case Todo = 'TODO';
    case Done = 'DONE';
}
