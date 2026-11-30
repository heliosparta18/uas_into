<?php

namespace App\Enums;

enum TaskStatus: string
{
    case Todo = 'todo';
    case InProgress = 'in_progress';
    case Done = 'done';

    /**
     * Get all allowed status string values.
     *
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /**
     * Determine whether transitioning to the target status is permitted.
     */
    public function canTransitionTo(self $target): bool
    {
        return match ($this) {
            self::Todo => in_array($target, [self::Todo, self::InProgress, self::Done], true),
            self::InProgress => in_array($target, [self::Todo, self::InProgress, self::Done], true),
            self::Done => in_array($target, [self::InProgress, self::Done], true),
        };
    }
}
