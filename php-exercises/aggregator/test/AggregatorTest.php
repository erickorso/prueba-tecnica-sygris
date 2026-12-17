<?php

declare(strict_types=1);

namespace App\Test;

use App\Aggregator;
use PHPUnit\Framework\TestCase;
use stdClass;
use TypeError;

/**
 * Tests that ship with the module.
 */
final class AggregatorTest extends TestCase
{
    public function testTheInputNodeIsNotMutated(): void
    {
        $node = (object) [
            'include' => true,
            'mode'    => 'sum',
            'value'   => 5,
            'items'   => [],
        ];

        Aggregator::aggregate($node);

        $this->assertSame(5, $node->value);
        $this->assertSame('sum', $node->mode);
    }

    public function testAggregatingTheSameNodeTwiceGivesTheSameResult(): void
    {
        $node = (object) [
            'include' => true,
            'mode'    => 'sum',
            'value'   => 5,
            'items'   => [],
        ];

        $first  = Aggregator::aggregate($node);
        $second = Aggregator::aggregate($node);

        $this->assertSame($first, $second);
    }

    public function testTheReadmeTreeSumsTo29(): void
    {
        $root = (object) [
            'include' => true,
            'mode'    => 'sum',
            'items'   => [
                (object) ['value' => 1],
                (object) ['value' => 2],
                (object) ['include' => false, 'items' => [
                    (object) ['value' => 3],
                    (object) ['value' => 4],
                ]],
                (object) ['items' => [
                    (object) ['value' => 5],
                    (object) ['include' => true, 'items' => [
                        (object) ['value' => 6],
                        (object) ['value' => 7],
                    ]],
                ]],
                (object) ['value' => 8],
            ],
        ];

        $this->assertSame(29, Aggregator::aggregate($root));
    }

    public function testAnExplicitIncludeReentersUnderAnExcludedParent(): void
    {
        $root = (object) [
            'include' => true,
            'items'   => [
                (object) [
                    'include' => false,
                    'value'   => 10,
                    'items'   => [
                        (object) ['value' => 3],
                        (object) ['include' => true, 'value' => 4],
                    ],
                ],
            ],
        ];

        $this->assertSame(4, Aggregator::aggregate($root));
    }

    public function testANodePointingAtAnAncestorFinishes(): void
    {
        $root = (object) [
            'include' => true,
            'value'   => 1,
            'items'   => [],
        ];
        $child = (object) [
            'value' => 2,
            'items' => [$root],
        ];
        $root->items = [$child];

        $this->assertSame(3, Aggregator::aggregate($root));
    }

    public function testACycleOnAnExcludedBranchIsRecorded(): void
    {
        $root = (object) [
            'include' => true,
            'value'   => 1,
            'items'   => [],
        ];
        $excluded = (object) [
            'include' => false,
            'value'   => 9,
            'items'   => [$root],
        ];
        $root->items = [$excluded];

        $this->assertSame(1, Aggregator::aggregate($root));
        $this->assertSame([$root], Aggregator::cycles());

        $plain = (object) [
            'include' => true,
            'value'   => 5,
            'items'   => [],
        ];

        $this->assertSame(5, Aggregator::aggregate($plain));
        $this->assertSame([], Aggregator::cycles());
    }

    public function testCountKeepsZeroAndSkipsEmptyValues(): void
    {
        $root = (object) [
            'include' => true,
            'mode'    => 'count',
            'value'   => '',
            'items'   => [
                (object) ['value' => 1],
                (object) ['value' => 0],
                (object) ['value' => null],
                (object) ['include' => true],
                (object) [
                    'mode'  => 'sum',
                    'value' => 8,
                    'items' => [(object) ['value' => 7]],
                ],
                (object) [
                    'mode'    => 'sum',
                    'include' => false,
                    'value'   => 4,
                ],
            ],
        ];

        $this->assertSame(4, Aggregator::aggregate($root));
    }

    public function testMaxKeepsTheGreatestParticipatingValue(): void
    {
        $root = (object) [
            'include' => true,
            'mode'    => 'max',
            'value'   => -1,
            'items'   => [
                (object) ['value' => 3],
                (object) ['value' => 0],
                (object) ['mode' => 'sum', 'value' => 8],
                (object) ['include' => false, 'value' => 20],
            ],
        ];

        $this->assertSame(8, Aggregator::aggregate($root));

        $negative = (object) [
            'include' => true,
            'mode'    => 'max',
            'value'   => -5,
            'items'   => [(object) ['value' => -1]],
        ];

        $this->assertSame(-1, Aggregator::aggregate($negative));

        $empty = (object) [
            'include' => true,
            'mode'    => 'max',
            'items'   => [
                (object) ['include' => false, 'value' => 5],
            ],
        ];

        $this->assertSame(0, Aggregator::aggregate($empty));
    }

    public function testConcatKeepsTheFirstAppearance(): void
    {
        $root = (object) [
            'include' => true,
            'mode'    => 'concat',
            'value'   => 'z',
            'items'   => [
                (object) ['value' => 'a'],
                (object) ['value' => 'b'],
                (object) ['value' => 'a'],
                (object) ['value' => 1],
                (object) ['value' => '1'],
                (object) ['mode' => 'sum', 'value' => 'b'],
                (object) ['include' => false, 'value' => 'c'],
            ],
        ];

        $this->assertSame('zab1', Aggregator::aggregate($root));

        $empty = (object) [
            'include' => true,
            'mode'    => 'concat',
            'items'   => [],
        ];

        $this->assertSame('', Aggregator::aggregate($empty));
    }

    public function testAggregateRejectsANonNode(): void
    {
        $this->expectException(TypeError::class);

        Aggregator::aggregate('x');
    }

    public function testAggregateRejectsNull(): void
    {
        $this->expectException(TypeError::class);

        Aggregator::aggregate(null);
    }

    public function testANodeWithoutItemsSumsItsValue(): void
    {
        $node = (object) [
            'include' => true,
            'value'   => 5,
        ];

        $this->assertSame(5, Aggregator::aggregate($node));
    }

    public function testIncludeMustBeBool(): void
    {
        $this->expectException(TypeError::class);

        Aggregator::aggregate((object) ['include' => 1, 'value' => 5]);
    }

    public function testItemsMustBeAList(): void
    {
        $this->expectException(TypeError::class);

        Aggregator::aggregate((object) ['include' => true, 'items' => 'no']);
    }

    public function testAnArrayChildIsRejected(): void
    {
        $this->expectException(TypeError::class);

        Aggregator::aggregate((object) [
            'include' => true,
            'items'   => [[1]],
        ]);
    }

    public function testSumRejectsATextValue(): void
    {
        $this->expectException(TypeError::class);

        Aggregator::aggregate((object) ['include' => true, 'value' => 'abc']);
    }

    public function testModeMustBeOneOfTheFour(): void
    {
        $this->expectException(TypeError::class);

        Aggregator::aggregate((object) ['include' => true, 'mode' => 'average', 'value' => 1]);
    }

    public function testSumKeepsADecimalPrice(): void
    {
        $node = (object) [
            'include' => true,
            'items'   => [
                (object) ['value' => 1.5],
                (object) ['value' => 1],
                null,
            ],
        ];

        $this->assertSame(2.5, Aggregator::aggregate($node));
    }
}
