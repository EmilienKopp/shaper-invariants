<?php

declare(strict_types=1);

namespace Splitstack\ShaperInvariants\Exceptions;

use RuntimeException;
use Throwable;

/**
 * A faked instance failed the domain's own invariants. Either the `#[Shape]` is
 * looser than an invariant demands, or the invariant is wrong. Carries the faker
 * seed so the exact failing instance is reproducible.
 */
final class ShapeViolation extends RuntimeException
{
    public function __construct(
        public readonly string $subject,
        public readonly int $seed,
        public readonly int $iteration,
        Throwable $cause,
    ) {
        parent::__construct(
            "Faked [{$subject}] violated its contract on iteration {$iteration} (seed {$seed}): {$cause->getMessage()}",
            0,
            $cause,
        );
    }
}
