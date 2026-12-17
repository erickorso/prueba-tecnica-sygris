<?php

declare(strict_types=1);

namespace App\Test;

use App\Aggregator;
use PHPUnit\Framework\TestCase;

final class FindingsTest extends TestCase
{
    public function testASubtreeModeReducesBeforeTheParent(): void
    {
        $node = (object) [
            'include' => true,
            'mode'    => 'sum',
            'items'   => [
                (object) ['value' => 10],
                (object) ['mode' => 'max', 'items' => [
                    (object) ['value' => 7],
                    (object) ['value' => 1],
                ]],
            ],
        ];

        $this->assertSame(17, Aggregator::aggregate($node));
    }

    public function testCountKeepsZero(): void
    {
        $node = (object) [
            'include' => true,
            'mode'    => 'count',
            'items'   => [
                (object) ['value' => 0],
                (object) ['value' => 4],
            ],
        ];

        $this->assertSame(2, Aggregator::aggregate($node));
    }

    public function testACycleOnAnExcludedBranchIsRecorded(): void
    {
        $root = (object) [
            'include' => true,
            'mode'    => 'sum',
            'value'   => 1,
        ];
        $excluded = (object) [
            'include' => false,
            'value'   => 9,
            'items'   => [$root],
        ];
        $root->items = [$excluded];

        $this->assertSame(1, Aggregator::aggregate($root));
        $this->assertSame(1, Aggregator::cyclesDetected());
    }
}
