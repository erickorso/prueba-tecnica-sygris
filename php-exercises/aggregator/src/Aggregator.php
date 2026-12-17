<?php

declare(strict_types=1);

namespace App;

use stdClass;

class Aggregator
{
    public static function aggregate(stdClass $node): int
    {
        return self::sum($node, false);
    }

    private static function sum(stdClass $node, bool $inherited): int
    {
        $total = 0;
        $active = self::participates($node, $inherited);
        $items = $node->items ?? [];

        foreach ($items as $child) {
            if ($child instanceof stdClass) {
                $total += self::sum($child, $active);
            } elseif ($active) {
                $total += $child;
            }
        }

        if ($active && isset($node->value)) {
            $total += $node->value;
        }

        return $total;
    }

    private static function participates(stdClass $node, bool $inherited): bool
    {
        if (property_exists($node, 'include')) {
            return $node->include === true;
        }

        return $inherited;
    }
}
