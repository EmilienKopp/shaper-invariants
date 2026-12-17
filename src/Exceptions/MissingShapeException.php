<?php

declare(strict_types=1);

namespace Splitstack\ShaperInvariants\Exceptions;

use LogicException;

/**
 * Thrown when `enforceShape()` is asked to enforce a property that carries no
 * `#[Shape]` attribute. There is nothing to derive an invariant from.
 */
final class MissingShapeException extends LogicException
{
    public static function for(string $property, string $class): self
    {
        return new self("No #[Shape] on [{$class}::\${$property}] to enforce.");
    }
}
