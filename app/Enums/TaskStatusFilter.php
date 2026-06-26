<?php

namespace App\Enums;

enum TaskStatusFilter: string
{
    case ALL = 'all';
    case TO_DO = 'todo';
    case IN_PROGRESS = 'in_progress';
    case DONE = 'done';

    /**
     * Get labels for UI display.
     */
    public function label(): string
    {
        return match($this) {
            self::ALL => 'All',
            self::TO_DO => 'To Do',
            self::IN_PROGRESS => 'In Progress',
            self::DONE => 'Done',
        };
    }

    /**
     * Returns all options mapped as value => label for dropdowns.
     */
    public static function filterOptions(): array
    {
        return collect(self::cases())
            ->pluck('label', 'value')
            ->toArray();
    }

    /**
     * Returns only the statuses that represent actual database records.
     */
    public static function databaseValues(): array
    {
        return collect(self::cases())
            ->reject(fn($case) => $case === self::ALL)
            ->pluck('value')
            ->toArray();
    }

    /**
     * Returns a plain array of all string values.
     * * @return array<string> ['all', 'todo', 'in_progress', 'done']
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public static function valuesAsComaSeparatedString(): string
    {
        return implode(',', self::values());
    }
}
