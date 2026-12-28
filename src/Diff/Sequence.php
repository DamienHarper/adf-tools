<?php

declare(strict_types=1);

namespace DH\Adf\Diff;

/**
 * Compares two lists of strings.
 *
 * @internal
 */
final class Sequence
{
    /**
     * Beyond this number of comparisons, what is not at the start nor at the end of both lists is considered as replaced.
     */
    private const int MAX_COMPARISONS = 4_000_000;

    /**
     * Returns the items the lists have in common, in the same order: as many as possible.
     *
     * @param list<string> $old
     * @param list<string> $new
     *
     * @return list<array{int, int}> indexes of each item in both lists
     */
    public static function match(array $old, array $new): array
    {
        $start = 0;
        $oldEnd = \count($old);
        $newEnd = \count($new);

        while ($start < $oldEnd && $start < $newEnd && $old[$start] === $new[$start]) {
            ++$start;
        }

        while ($oldEnd > $start && $newEnd > $start && $old[$oldEnd - 1] === $new[$newEnd - 1]) {
            --$oldEnd;
            --$newEnd;
        }

        $matches = array_map(static fn (int $i): array => [$i, $i], 0 === $start ? [] : range(0, $start - 1));

        foreach (self::matchMiddle(\array_slice($old, $start, $oldEnd - $start), \array_slice($new, $start, $newEnd - $start)) as [$i, $j]) {
            $matches[] = [$start + $i, $start + $j];
        }

        for ($i = 0; $i < \count($old) - $oldEnd; ++$i) {
            $matches[] = [$oldEnd + $i, $newEnd + $i];
        }

        return $matches;
    }

    /**
     * @param list<string> $old
     * @param list<string> $new
     *
     * @return list<array{int, int}>
     */
    private static function matchMiddle(array $old, array $new): array
    {
        $width = \count($new);

        if ([] === $old || [] === $new || \count($old) * $width > self::MAX_COMPARISONS) {
            return [];
        }

        // longest common subsequence, from the end; the steps take one byte each
        $lengths = array_fill(0, $width + 1, 0);
        $steps = [];

        for ($i = \count($old) - 1; $i >= 0; --$i) {
            $row = [$width => 0];
            $line = str_repeat(' ', $width);

            for ($j = $width - 1; $j >= 0; --$j) {
                if ($old[$i] === $new[$j]) {
                    $row[$j] = $lengths[$j + 1] + 1;
                    $line[$j] = '=';
                } elseif ($lengths[$j] >= $row[$j + 1]) {
                    $row[$j] = $lengths[$j];
                    $line[$j] = '-';
                } else {
                    $row[$j] = $row[$j + 1];
                    $line[$j] = '+';
                }
            }

            $lengths = $row;
            $steps[$i] = $line;
        }

        $matches = [];
        $i = $j = 0;

        while ($i < \count($old) && $j < $width) {
            $step = $steps[$i][$j];

            if ('=' === $step) {
                $matches[] = [$i, $j];
            }

            $i += '+' === $step ? 0 : 1;
            $j += '-' === $step ? 0 : 1;
        }

        return $matches;
    }
}
