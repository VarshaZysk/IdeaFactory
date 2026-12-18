<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\Str;

/**
 * Turns a due date into words, the same way everywhere:
 * the badge on the cards and idea page, the bell and the reminder email.
 *
 * Usage: DueLabel::for($idea->due_on)  → ['state' => 'tomorrow', 'label' => 'Due tomorrow', 'days' => 1]
 */
class DueLabel
{
    /**
     * @return array{state: string, label: string, days: int}
     */
    public static function for(CarbonInterface $date): array
    {
        // Whole days from today (negative = in the past), in the app timezone (Asia/Kolkata).
        $days = (int) today()->diffInDays($date->copy()->startOfDay(), false);

        [$state, $label] = match (true) {
            $days < 0 => ['overdue', 'Overdue by '.abs($days).' '.Str::plural('day', abs($days))],
            $days === 0 => ['today', 'Due today'],
            $days === 1 => ['tomorrow', 'Due tomorrow'],
            $days <= 7 => ['soon', 'Due in '.$days.' days'],
            default => ['later', self::plain($date)],
        };

        return ['state' => $state, 'label' => $label, 'days' => $days];
    }

    /**
     * The date without any urgency, e.g. "Due 20 Jan".
     */
    public static function plain(CarbonInterface $date): string
    {
        return 'Due '.$date->format($date->isCurrentYear() ? 'j M' : 'j M Y');
    }
}
