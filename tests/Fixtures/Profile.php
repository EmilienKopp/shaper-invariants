<?php

declare(strict_types=1);

namespace Splitstack\ShaperInvariants\Tests\Fixtures;

use Splitstack\Invariants\Contracts\EnforcesInvariants;
use Splitstack\Shaper\Shape;
use Splitstack\ShaperInvariants\EnforcesShapes;

/**
 * Exercises an optional shape (null admitted) and an unshaped property (ignored by
 * the auto tier). Mutable so a test can poke an invalid value past the constructor.
 */
class Profile implements EnforcesInvariants
{
    use EnforcesShapes;

    public function __construct(
        #[Shape('string|min:3|max:20')]
        public string $username,
        #[Shape('email', optional: 0.5)]
        public ?string $recoveryEmail,
        public int $loginCount = 0,
    ) {}
}
