<?php

namespace App\Support;

use Carbon\Carbon;
use Illuminate\Support\Facades\Storage;

class HabitCalendar
{
    public const START_YEAR = 2026;

    public const START_MONTH = 12;

    public const START_DAY = 10;

    public const FILE = 'secret-habits.json';

    public static function endYear(?Carbon $today = null): int
    {
        $today ??= now();

        return max(2027, (int) $today->year);
    }

    public static function contains(string $date, ?Carbon $today = null): bool
    {
        $day = Carbon::createFromFormat('Y-m-d', $date)->startOfDay();
        $start = Carbon::create(self::START_YEAR, self::START_MONTH, self::START_DAY)->startOfDay();
        $end = Carbon::create(self::endYear($today), 12, 31)->endOfDay();

        return $day->betweenIncluded($start, $end);
    }

    public static function marks(): array
    {
        if (! Storage::disk('local')->exists(self::FILE)) {
            return [];
        }

        $decoded = json_decode(Storage::disk('local')->get(self::FILE), true);

        return is_array($decoded) ? $decoded : [];
    }

    public static function save(string $date, string $status): array
    {
        $path = Storage::disk('local')->path(self::FILE);
        $directory = dirname($path);

        if (! is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        $handle = fopen($path, 'c+');
        flock($handle, LOCK_EX);

        $raw = stream_get_contents($handle);
        $marks = json_decode($raw ?: '{}', true);
        if (! is_array($marks)) {
            $marks = [];
        }

        if ($status === 'clear') {
            unset($marks[$date]);
        } else {
            $marks[$date] = $status;
        }

        ksort($marks);

        ftruncate($handle, 0);
        rewind($handle);
        fwrite($handle, json_encode($marks));
        fflush($handle);
        flock($handle, LOCK_UN);
        fclose($handle);

        return $marks;
    }

    public static function report(array $marks, ?Carbon $today = null): array
    {
        $today ??= now();
        $month = ['main' => 0, 'off' => 0];
        $year = ['main' => 0, 'off' => 0];

        foreach ($marks as $date => $status) {
            if (! in_array($status, ['main', 'off'], true)) {
                continue;
            }

            try {
                $day = Carbon::createFromFormat('Y-m-d', (string) $date);
            } catch (\Throwable) {
                continue;
            }

            if ($day->isSameMonth($today)) {
                $month[$status]++;
            }

            if ($day->year === (int) $today->year) {
                $year[$status]++;
            }
        }

        return [
            'month' => $month,
            'year' => $year,
        ];
    }
}
