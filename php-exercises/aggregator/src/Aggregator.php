<?php

declare(strict_types=1);

namespace App;

use SplObjectStorage;
use stdClass;

class Aggregator
{
    /** @var list<stdClass> */
    private static array $cycles = [];

    public static function aggregate(stdClass $node): int
    {
        self::$cycles = [];
        $mode = property_exists($node, 'mode') && is_string($node->mode) ? $node->mode : 'sum';

        $values = [];
        self::collect($node, false, new SplObjectStorage(), $values);

        return self::finish($values, $mode);
    }

    /** @return list<stdClass> */
    public static function cycles(): array
    {
        return self::$cycles;
    }

    /** @param list<mixed> $values */
    private static function collect(stdClass $node, bool $inherited, SplObjectStorage $branch, array &$values): void
    {
        if ($branch->contains($node)) {
            self::$cycles[] = $node;

            return;
        }

        $branch->attach($node);

        $active = self::participates($node, $inherited);

        if ($active && isset($node->value)) {
            $values[] = $node->value;
        }

        $items = $node->items ?? [];

        foreach ($items as $child) {
            if ($child instanceof stdClass) {
                self::collect($child, $active, $branch, $values);
            } elseif ($active) {
                $values[] = $child;
            }
        }

        $branch->detach($node);
    }

    private static function participates(stdClass $node, bool $inherited): bool
    {
        if (property_exists($node, 'include')) {
            return $node->include === true;
        }

        return $inherited;
    }

    /** @param list<mixed> $values */
    private static function finish(array $values, string $mode): int
    {
        if ($mode === 'count') {
            return self::countValues($values);
        }

        if ($mode === 'max') {
            return self::maximum($values);
        }

        return self::sumValues($values);
    }

    /** @param list<mixed> $values */
    private static function sumValues(array $values): int
    {
        $total = 0;

        foreach ($values as $value) {
            $total += $value;
        }

        return $total;
    }

    /** @param list<mixed> $values */
    private static function countValues(array $values): int
    {
        $count = 0;

        foreach ($values as $value) {
            if ($value === null || $value === '') {
                continue;
            }

            $count++;
        }

        return $count;
    }

    /** @param list<mixed> $values */
    private static function maximum(array $values): int
    {
        $best = null;

        foreach ($values as $value) {
            if ($best === null || $value > $best) {
                $best = $value;
            }
        }

        return $best ?? 0;
    }
}
