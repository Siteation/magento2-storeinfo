<?php declare(strict_types=1);

/**
 * @author Siteation (https://siteation.dev/)
 * @copyright Copyright 2021 Siteation (https://siteation.dev/)
 * @license MIT
 */

namespace Siteation\StoreInfo\Model;

/**
 * Turns the free-text opening hours ("9:00 - 18:00", "09:00-12:00, 13:30-18:00", "9u-18u", "Closed")
 * into time ranges in minutes since midnight.
 */
class HoursParser
{
    private const CLOSED_KEYWORDS = ['closed', 'gesloten', 'geschlossen', 'fermé', 'ferme', '-'];

    private const RANGE_SEPARATOR = '/\s*(?:,|;|&|\/|\s(?:and|en|und|et)\s)\s*/u';

    // 9 | 9h | 9u | 9:00 | 9.00 | 9u30, followed by a dash or "to/tot/bis/à", optionally ending in h/u/uur
    private const RANGE_PATTERN = '/^(\d{1,2})(?:[:.hu](\d{2})?)?\s*(?:-|to|tot|bis|à)\s*'
        . '(\d{1,2})(?:[:.hu](\d{2})?)?\s*(?:uur|u|h)?$/u';

    /**
     * Returns the sorted [start, end] ranges, an empty list when closed or null when the value can not be read.
     */
    public function parse(string $value): ?array
    {
        $normalized = str_replace(['–', '—'], '-', mb_strtolower(trim($value)));
        if ($normalized === '' || in_array($normalized, self::CLOSED_KEYWORDS, true)) {
            return [];
        }

        $ranges = [];
        foreach ((array) preg_split(self::RANGE_SEPARATOR, $normalized) as $part) {
            $part = trim((string) $part);
            if ($part === '') {
                continue;
            }

            $range = $this->parseRange($part);
            if ($range === null) {
                return null;
            }

            $ranges[] = $range;
        }

        if (empty($ranges)) {
            return null;
        }

        usort($ranges, fn(array $a, array $b): int => $a[0] <=> $b[0]);
        for ($i = 1, $count = count($ranges); $i < $count; $i++) {
            if ($ranges[$i][0] < $ranges[$i - 1][1]) {
                return null;
            }
        }

        return $ranges;
    }

    /**
     * Merges the ranges of several rows for the same day, e.g. two rows for Monday.
     */
    public function merge(array $ranges, array $additional): array
    {
        $all = array_merge($ranges, $additional);
        usort($all, fn(array $a, array $b): int => $a[0] <=> $b[0]);

        $merged = [];
        foreach ($all as $range) {
            $last = count($merged) - 1;
            if ($last >= 0 && $range[0] <= $merged[$last][1]) {
                $merged[$last][1] = max($merged[$last][1], $range[1]);
                continue;
            }

            $merged[] = $range;
        }

        return $merged;
    }

    private function parseRange(string $part): ?array
    {
        if (!preg_match(self::RANGE_PATTERN, $part, $matches)) {
            return null;
        }

        $start = $this->toMinutes((int) $matches[1], (int) ($matches[2] ?? 0));
        $end = $this->toMinutes((int) $matches[3], (int) ($matches[4] ?? 0));
        if ($start === null || $end === null || $start >= $end) {
            return null;
        }

        return [$start, $end];
    }

    private function toMinutes(int $hours, int $minutes): ?int
    {
        if ($hours > 24 || $minutes > 59 || ($hours === 24 && $minutes > 0)) {
            return null;
        }

        return $hours * 60 + $minutes;
    }
}
