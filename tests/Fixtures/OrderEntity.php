<?php

declare(strict_types=1);

namespace Splitstack\ShaperInvariants\Tests\Fixtures;

use Splitstack\Invariants\Contracts\EnforcesInvariants;
use Splitstack\Invariants\Invariant;
use Splitstack\Shaper\Shape;
use Splitstack\ShaperInvariants\EnforcesShapes;

/**
 * A consistent entity: every #[Shape] is fakeable and every invariant holds for any
 * fake. ShapeProperty::of(OrderEntity::class)->check() passes.
 */
final class OrderEntity implements EnforcesInvariants
{
    use EnforcesShapes;

    /** @param list<string> $itemIds */
    public function __construct(
        #[Shape('email')]
        public readonly string $email,
        #[Shape('array|min:1')]
        public readonly array $itemIds,
        #[Shape('integer|between:1,5')]
        public readonly int $quantity,
    ) {}

    /** Explicit tier: the #[Shape] on itemIds, enforced as a discovered invariant. */
    public function needsAtLeastOneItem(): Invariant
    {
        return $this->enforceShape('itemIds');
    }
}
