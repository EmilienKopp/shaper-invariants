<?php

declare(strict_types=1);

namespace Splitstack\ShaperInvariants\Tests\Fixtures;

use Splitstack\Invariants\Contracts\EnforcesInvariants;
use Splitstack\Invariants\Invariant;
use Splitstack\Shaper\Shape;
use Splitstack\ShaperInvariants\EnforcesShapes;

/**
 * An adversarial entity: the two dates are faked independently, so nothing stops a
 * fake with check-in after check-out. The cross-field invariant a #[Shape] cannot
 * express catches it. ShapeProperty::of(Reservation::class)->check() throws.
 */
final class Reservation implements EnforcesInvariants
{
    use EnforcesShapes;

    public function __construct(
        #[Shape('date')]
        public readonly string $checkIn,
        #[Shape('date')]
        public readonly string $checkOut,
    ) {}

    public function checkInBeforeCheckOut(): Invariant
    {
        return Invariant::make(
            rule: fn (): bool => strtotime($this->checkIn) <= strtotime($this->checkOut),
            message: 'check-in must not be after check-out',
        );
    }
}
