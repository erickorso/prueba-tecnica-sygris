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

        return self::reduce($node, false, new SplObjectStorage(), $mode);
    }

    /** @return list<stdClass> */
    public static function cycles(): array
    {
        return self::$cycles;
    }

    private static function reduce(stdClass $node, bool $inherited, SplObjectStorage $branch, string $mode): int
    {
        if ($branch->contains($node)) {
            self::$cycles[] = $node;

            return 0;
        }

        $branch->attach($node);

        $total = 0;
        $active = self::participates($node, $inherited);
        $items = $node->items ?? [];

        foreach ($items as $child) {
            if ($child instanceof stdClass) {
                $total += self::reduce($child, $active, $branch, $mode);
            } elseif ($active) {
                $total = self::contribute($total, $child, $mode);
            }
        }

        if ($active && isset($node->value)) {
            $total = self::contribute($total, $node->value, $mode);
        }

        $branch->detach($node);

        return $total;
    }

    private static function participates(stdClass $node, bool $inherited): bool
    {
        if (property_exists($node, 'include')) {
            return $node->include === true;
        }

        return $inherited;
    }

    private static function contribute(int $total, mixed $value, string $mode): int
    {
        if ($mode === 'count') {
            return $value === null || $value === '' ? $total : $total + 1;
        }

        return $total + $value;
    }
}
