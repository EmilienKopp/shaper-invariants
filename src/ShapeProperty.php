<?php

declare(strict_types=1);

namespace Splitstack\ShaperInvariants;

use Splitstack\Invariants\Contracts\EnforcesInvariants;
use Splitstack\Shaper\Shaper;
use Splitstack\ShaperInvariants\Exceptions\ShapeViolation;
use Throwable;

/**
 * Property test for a domain model: Shaper says what valid data looks like, the model's
 * invariants say what valid data must satisfy. This fakes N instances and asserts each
 * against the model's own contract. A failure means the two disagree, and is a real bug
 * in one of them. Each iteration is seeded, so a failure reproduces exactly.
 *
 * @template T of object
 */
final class ShapeProperty
{
    private int $times = 100;

    private int $seed = 0;

    /** @param class-string<T> $class */
    private function __construct(private readonly string $class) {}

    /**
     * @param  class-string<T>  $class
     * @return self<T>
     */
    public static function of(string $class): self
    {
        return new self($class);
    }

    /** @return self<T> */
    public function times(int $times): self
    {
        $this->times = $times;

        return $this;
    }

    /** @return self<T> */
    public function seed(int $seed): self
    {
        $this->seed = $seed;

        return $this;
    }

    /**
     * Fake every instance and assert its contract. Throws {@see ShapeViolation} on the
     * first instance that fails, naming the seed that reproduces it.
     */
    public function check(): void
    {
        for ($i = 0; $i < $this->times; $i++) {
            $seed = $this->seed + $i;
            Shaper::seed($seed);
            $instance = Shaper::make($this->class);

            try {
                if (method_exists($instance, 'assertShapes')) {
                    $instance->assertShapes();
                }
                if ($instance instanceof EnforcesInvariants) {
                    $instance->assertInvariants();
                }
            } catch (Throwable $e) {
                Shaper::seed(null);

                throw new ShapeViolation($this->class, $seed, $i, $e);
            }
        }

        Shaper::seed(null);
    }
}
