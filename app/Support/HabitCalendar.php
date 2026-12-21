<?php

namespace App\Support;

use App\Models\SecretHabitMark;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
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

    public static function editable(string $date, ?Carbon $today = null): bool
    {
        $today ??= now();

        if (! self::contains($date, $today)) {
            return false;
        }

        $day = Carbon::createFromFormat('Y-m-d', $date)->startOfDay();

        return $day->lessThanOrEqualTo($today->copy()->startOfDay());
    }

    public static function marks(): array
    {
        self::importLegacyFile();

        $marks = [];

        foreach (SecretHabitMark::query()->orderBy('marked_on')->get() as $row) {
            $date = $row->marked_on?->toDateString();
            if (! is_string($date) || ! in_array($row->status, ['main', 'off'], true)) {
                continue;
            }

            if (! self::contains($date)) {
                continue;
            }

            $marks[$date] = $row->status;
        }

        ksort($marks);

        return $marks;
    }

    public static function save(string $date, string $status): array
    {
        self::importLegacyFile();

        if ($status === 'clear') {
            SecretHabitMark::query()->whereDate('marked_on', $date)->delete();
        } else {
            SecretHabitMark::query()->updateOrCreate(
                ['marked_on' => $date],
                ['status' => $status]
            );
        }

        return self::marks();
    }

    private static function importLegacyFile(): void
    {
        if (! Storage::disk('local')->exists(self::FILE)) {
            return;
        }

        $raw = json_decode(Storage::disk('local')->get(self::FILE) ?: '{}', true);
        $clean = self::onlyAllowed(is_array($raw) ? $raw : []);

        foreach ($clean as $date => $status) {
            try {
                SecretHabitMark::query()->firstOrCreate(
                    ['marked_on' => $date],
                    ['status' => $status]
                );
            } catch (QueryException) {
                // Another device already stored this date.
            }
        }

        Storage::disk('local')->move(self::FILE, self::FILE.'.imported');
    }

    /**
     * @param  array<string, mixed>  $marks
     * @return array<string, string>
     */
    private static function onlyAllowed(array $marks): array
    {
        $clean = [];

        foreach ($marks as $date => $status) {
            if (! is_string($date) || ! in_array($status, ['main', 'off'], true)) {
                continue;
            }

            if (! self::contains($date)) {
                continue;
            }

            $clean[$date] = $status;
        }

        ksort($clean);

        return $clean;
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
