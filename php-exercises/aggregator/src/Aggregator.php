<?php

declare(strict_types=1);

namespace App;

use SplObjectStorage;
use stdClass;

class Aggregator
{
    /** @var list<stdClass> */
    private static array $cycles = [];

    public static function aggregate(stdClass $node): int|float|string
    {
        self::$cycles = [];

        $values = [];
        self::collect($node, false, new SplObjectStorage(), $values);

        return self::finish($values, self::modeOf($node));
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

        foreach (self::itemsOf($node) as $child) {
            if ($child instanceof stdClass) {
                self::collect($child, $active, $branch, $values);
            } elseif (is_array($child) || is_object($child)) {
                throw new \TypeError('items must contain nodes or values');
            } elseif ($active && $child !== null) {
                $values[] = $child;
            }
        }

        $branch->detach($node);
    }

    private static function participates(stdClass $node, bool $inherited): bool
    {
        if (!property_exists($node, 'include')) {
            return $inherited;
        }

        if (!is_bool($node->include)) {
            throw new \TypeError('include must be a bool');
        }

        return $node->include;
    }

    /** @return list<mixed> */
    private static function itemsOf(stdClass $node): array
    {
        if (!property_exists($node, 'items') || $node->items === null) {
            return [];
        }

        if (!is_array($node->items)) {
            throw new \TypeError('items must be a list');
        }

        return $node->items;
    }

    private static function modeOf(stdClass $node): string
    {
        if (!property_exists($node, 'mode')) {
            return 'sum';
        }

        if ($node->mode === 'sum' || $node->mode === 'count' || $node->mode === 'max' || $node->mode === 'concat') {
            return $node->mode;
        }

        throw new \TypeError('mode must be sum, count, max or concat');
    }

    /** @param list<mixed> $values */
    private static function finish(array $values, string $mode): int|float|string
    {
        if ($mode === 'count') {
            return self::countValues($values);
        }

        if ($mode === 'max') {
            return self::maximum($values);
        }

        if ($mode === 'concat') {
            return self::concatenate($values);
        }

        return self::sumValues($values);
    }

    /** @param list<mixed> $values */
    private static function sumValues(array $values): int|float
    {
        $total = 0;

        foreach ($values as $value) {
            $total += self::number($value);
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
    private static function maximum(array $values): int|float
    {
        $best = null;

        foreach ($values as $value) {
            $number = self::number($value);

            if ($best === null || $number > $best) {
                $best = $number;
            }
        }

        return $best ?? 0;
    }

    private static function number(mixed $value): int|float
    {
        if (is_int($value) || is_float($value)) {
            return $value;
        }

        throw new \TypeError('value must be a number');
    }

    /** @param list<mixed> $values */
    private static function concatenate(array $values): string
    {
        $seen = [];
        $result = '';

        foreach ($values as $value) {
            $piece = (string) $value;

            if (isset($seen[$piece])) {
                continue;
            }

            $seen[$piece] = true;
            $result .= $piece;
        }

        return $result;
    }
}
