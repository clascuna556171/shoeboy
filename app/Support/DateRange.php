<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Resolves a reporting period (named preset or custom dates) into inclusive
 * datetime bounds, and exposes labels/query helpers for the UI.
 *
 * Trailing "last N days" ranges include today. Calendar ranges end today
 * (latest complete data) except "last N" calendar periods which cover the
 * full previous period. Weeks start on Monday.
 */
class DateRange
{
    public const GROUPS = [
        'Browse' => [
            'by_day' => 'By day',
            'by_week' => 'By week',
            'by_month' => 'By month',
            'by_year' => 'By year',
        ],
        'Quick' => [
            'today' => 'Today',
            'last7' => 'Last 7 days',
            'last14' => 'Last 14 days',
            'last28' => 'Last 28 days',
            'last30' => 'Last 30 days',
        ],
        'Calendar' => [
            'this_week' => 'This week',
            'last_week' => 'Last week',
            'this_month' => 'This month',
            'last_month' => 'Last month',
            'this_quarter' => 'This quarter',
            'last_quarter' => 'Last quarter',
            'this_year' => 'This year',
            'last_year' => 'Last year',
        ],
        'Other' => [
            'last12_months' => 'Last 12 months',
            'all' => 'All time',
            'custom' => 'Custom dates',
        ],
    ];

    /** Older export-style preset keys kept working after the rename. */
    private const LEGACY = [
        'week' => 'this_week',
        'month' => 'this_month',
        'year' => 'this_year',
    ];

    public function __construct(
        public readonly string $preset,
        public readonly ?CarbonImmutable $start = null,
        public readonly ?CarbonImmutable $end = null,
        public readonly ?CarbonImmutable $anchor = null,
    ) {}

    /** @return array<string, string> */
    public static function labels(): array
    {
        return array_merge(...array_values(self::GROUPS));
    }

    /** @return array<string, array<string, string>> */
    public static function groupedPresets(): array
    {
        return self::GROUPS;
    }

    /** @return array<int, string> */
    public static function validPresets(): array
    {
        return array_values(array_unique(array_merge(
            array_keys(self::labels()),
            array_keys(self::LEGACY),
        )));
    }

    public static function fromRequest(Request $request, string $default = 'all'): self
    {
        $rawPreset = $request->query('preset');
        $preset = is_string($rawPreset) && trim($rawPreset) !== ''
            ? self::normalize($rawPreset)
            : null;

        $startInput = self::dateInput($request->query('start_date'));
        $endInput = self::dateInput($request->query('end_date'));

        if ($preset === null) {
            $preset = ($startInput !== null || $endInput !== null)
                ? 'custom'
                : self::normalize($default);
        }

        if (! array_key_exists($preset, self::labels())) {
            throw ValidationException::withMessages([
                'preset' => 'Choose a valid date range.',
            ]);
        }

        if ($preset === 'all') {
            return new self('all');
        }

        if (self::isBrowsePreset($preset)) {
            return self::fromBrowse($preset, $request);
        }

        if ($preset !== 'custom') {
            [$start, $end] = self::resolvePreset($preset, CarbonImmutable::now());

            return new self($preset, $start, $end);
        }

        if ($startInput === null && $endInput === null) {
            throw ValidationException::withMessages([
                'start_date' => 'Choose a start date, an end date, or both for a custom range.',
            ]);
        }

        $errors = [];
        $start = null;
        $end = null;

        if ($startInput !== null) {
            $parsed = self::parseDate($startInput);
            if ($parsed === null) {
                $errors['start_date'] = 'Enter a valid start date.';
            } else {
                $start = $parsed->startOfDay();
            }
        }

        if ($endInput !== null) {
            $parsed = self::parseDate($endInput);
            if ($parsed === null) {
                $errors['end_date'] = 'Enter a valid end date.';
            } else {
                $end = $parsed->endOfDay();
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        if ($start && $end && $start->greaterThan($end)) {
            throw ValidationException::withMessages([
                'end_date' => 'The end date must be on or after the start date.',
            ]);
        }

        return new self('custom', $start, $end);
    }

    private static function isBrowsePreset(string $preset): bool
    {
        return array_key_exists($preset, self::GROUPS['Browse']);
    }

    private static function fromBrowse(string $preset, Request $request): self
    {
        $anchorInput = self::dateInput($request->query('anchor'));
        $anchor = null;

        if ($anchorInput !== null) {
            $anchor = self::parseDate($anchorInput);
            if ($anchor === null) {
                throw ValidationException::withMessages([
                    'anchor' => 'Enter a valid date to browse.',
                ]);
            }
        }

        $today = CarbonImmutable::now()->startOfDay();
        $anchor ??= $today;

        $unit = substr($preset, 3);
        [$start, $end] = self::resolveBrowsePeriod($unit, $anchor, $today);

        if ($start->greaterThan($today)) {
            throw ValidationException::withMessages([
                'anchor' => 'Cannot browse future periods.',
            ]);
        }

        return new self($preset, $start, $end, $anchor);
    }

    /**
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    private static function resolveBrowsePeriod(string $unit, CarbonImmutable $anchor, CarbonImmutable $today): array
    {
        $endOfToday = $today->endOfDay();

        [$start, $end] = match ($unit) {
            'day' => [$anchor->startOfDay(), $anchor->endOfDay()],
            'week' => [
                $anchor->startOfWeek(),
                $anchor->startOfWeek()->addDays(6)->endOfDay(),
            ],
            'month' => [$anchor->startOfMonth(), $anchor->endOfMonth()],
            'year' => [$anchor->startOfYear(), $anchor->endOfYear()],
            default => throw ValidationException::withMessages([
                'preset' => 'Choose a valid date range.',
            ]),
        };

        if ($end->greaterThan($endOfToday)) {
            $end = $endOfToday;
        }

        return [$start, $end];
    }

    /**
     * @return array{0: CarbonImmutable, 1: CarbonImmutable}
     */
    private static function resolvePreset(string $preset, CarbonImmutable $now): array
    {
        $today = $now->startOfDay();
        $endOfToday = $today->endOfDay();
        $weekStart = $today->startOfWeek();
        $monthStart = $today->startOfMonth();
        $quarterStart = $today->startOfQuarter();
        $yearStart = $today->startOfYear();

        return match ($preset) {
            'today' => [$today, $endOfToday],
            'last7' => [$today->subDays(6), $endOfToday],
            'last14' => [$today->subDays(13), $endOfToday],
            'last28' => [$today->subDays(27), $endOfToday],
            'last30' => [$today->subDays(29), $endOfToday],
            'this_week' => [$weekStart, $endOfToday],
            'last_week' => [$weekStart->subWeek(), $weekStart->subDay()->endOfDay()],
            'this_month' => [$monthStart, $endOfToday],
            'last_month' => [$monthStart->subMonth(), $monthStart->subDay()->endOfDay()],
            'this_quarter' => [$quarterStart, $endOfToday],
            'last_quarter' => [$quarterStart->subQuarter(), $quarterStart->subDay()->endOfDay()],
            'this_year' => [$yearStart, $endOfToday],
            'last_year' => [$yearStart->subYear(), $yearStart->subDay()->endOfDay()],
            'last12_months' => [$monthStart->subMonths(11), $endOfToday],
            default => throw ValidationException::withMessages([
                'preset' => 'Choose a valid date range.',
            ]),
        };
    }

    private static function normalize(string $preset): string
    {
        $preset = strtolower(trim($preset));

        return self::LEGACY[$preset] ?? $preset;
    }

    private static function dateInput(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $value = trim($value);

        return $value === '' ? null : $value;
    }

    private static function parseDate(string $value): ?CarbonImmutable
    {
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }

        try {
            $parsed = CarbonImmutable::createFromFormat('!Y-m-d', $value);
        } catch (\Throwable) {
            return null;
        }

        if (! $parsed || $parsed->format('Y-m-d') !== $value) {
            return null;
        }

        return $parsed;
    }

    public function isAll(): bool
    {
        return $this->start === null && $this->end === null;
    }

    public function startDate(): ?string
    {
        return $this->start?->toDateString();
    }

    public function endDate(): ?string
    {
        return $this->end?->toDateString();
    }

    public function presetLabel(): string
    {
        return self::labels()[$this->preset] ?? 'Custom dates';
    }

    public function rangeLabel(): string
    {
        if ($this->isAll()) {
            return 'all dates';
        }

        if ($this->start && $this->end) {
            if ($this->start->toDateString() === $this->end->toDateString()) {
                return $this->start->format('M j, Y');
            }

            if ($this->start->year === $this->end->year) {
                return $this->start->format('M j').' – '.$this->end->format('M j, Y');
            }

            return $this->start->format('M j, Y').' – '.$this->end->format('M j, Y');
        }

        if ($this->start) {
            return 'from '.$this->start->format('M j, Y');
        }

        return 'until '.$this->end->format('M j, Y');
    }

    public function isBrowse(): bool
    {
        return self::isBrowsePreset($this->preset);
    }

    public function browseUnit(): ?string
    {
        return $this->isBrowse() ? substr($this->preset, 3) : null;
    }

    /** Anchor date for the previous period, or null when not browsing. */
    public function previousBrowseAnchor(): ?string
    {
        if (! $this->isBrowse() || ! $this->start) {
            return null;
        }

        return $this->start->subDay()->toDateString();
    }

    /** Anchor date for the next period, or null when already at the current period. */
    public function nextBrowseAnchor(): ?string
    {
        if (! $this->isBrowse() || ! $this->start) {
            return null;
        }

        $next = match ($this->browseUnit()) {
            'day' => $this->start->addDay(),
            'week' => $this->start->addWeek(),
            'month' => $this->start->addMonth(),
            'year' => $this->start->addYear(),
            default => null,
        };

        if ($next === null) {
            return null;
        }

        $today = CarbonImmutable::now()->startOfDay();

        return $next->lessThanOrEqualTo($today) ? $next->toDateString() : null;
    }

    /** Short label for the browsed calendar period (e.g. "December 2026"). */
    public function periodLabel(): string
    {
        if (! $this->isBrowse() || ! $this->start || ! $this->end) {
            return $this->rangeLabel();
        }

        return match ($this->preset) {
            'by_day' => $this->start->format('M j, Y'),
            'by_month' => $this->start->format('F Y'),
            'by_year' => $this->start->format('Y'),
            'by_week' => $this->weekRangeLabel($this->start, $this->end),
            default => $this->rangeLabel(),
        };
    }

    private function weekRangeLabel(CarbonImmutable $start, CarbonImmutable $end): string
    {
        if ($start->year === $end->year && $start->month === $end->month) {
            return $start->format('M j').' – '.$end->format('j, Y');
        }

        if ($start->year === $end->year) {
            return $start->format('M j').' – '.$end->format('M j, Y');
        }

        return $start->format('M j, Y').' – '.$end->format('M j, Y');
    }

    /** @return array<string, string> */
    public function toQuery(): array
    {
        $query = ['preset' => $this->preset];

        if ($this->preset === 'custom') {
            if ($this->startDate() !== null) {
                $query['start_date'] = $this->startDate();
            }
            if ($this->endDate() !== null) {
                $query['end_date'] = $this->endDate();
            }
        }

        if ($this->isBrowse() && $this->anchor) {
            $query['anchor'] = $this->anchor->toDateString();
        }

        return $query;
    }

    /** Bound a datetime column to the range (inclusive). */
    public function applyTo(Builder $query, string $column): Builder
    {
        if ($this->start) {
            $query->where($column, '>=', $this->start);
        }

        if ($this->end) {
            $query->where($column, '<=', $this->end);
        }

        return $query;
    }

    /** Bound a date-only column to the range (inclusive). */
    public function applyToDate(Builder $query, string $column): Builder
    {
        if ($this->start) {
            $query->whereDate($column, '>=', $this->start->toDateString());
        }

        if ($this->end) {
            $query->whereDate($column, '<=', $this->end->toDateString());
        }

        return $query;
    }
}
