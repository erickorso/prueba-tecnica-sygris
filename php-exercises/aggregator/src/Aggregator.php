<?php

declare(strict_types=1);

namespace App;

use SplObjectStorage;
use stdClass;

class Aggregator
{
    public static function aggregate(stdClass $node): int
    {
        return self::sum($node, false, new SplObjectStorage());
    }

    private static function sum(stdClass $node, bool $inherited, SplObjectStorage $branch): int
    {
        if ($branch->contains($node)) {
            return 0;
        }

        $branch->attach($node);

        $total = 0;
        $active = self::participates($node, $inherited);
        $items = $node->items ?? [];

        foreach ($items as $child) {
            if ($child instanceof stdClass) {
                $total += self::sum($child, $active, $branch);
            } elseif ($active) {
                $total += $child;
            }
        }

        if ($active && isset($node->value)) {
            $total += $node->value;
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
}
