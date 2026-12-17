<?php

declare(strict_types=1);

namespace Splitstack\ShaperInvariants;

use ReflectionClass;
use Splitstack\Invariants\Concerns\AssertsInvariants;
use Splitstack\Invariants\Contracts\EnforcesInvariants;
use Splitstack\Invariants\Exceptions\InvariantViolationException;
use Splitstack\Invariants\Exceptions\StrictViolationException;
use Splitstack\Invariants\HydrationPolicy;
use Splitstack\Invariants\Invariant;
use Splitstack\Shaper\Shape;
use Splitstack\Shaper\Shaper;
use Splitstack\ShaperInvariants\Exceptions\MissingShapeException;

/**
 * Turns a `#[Shape]` declaration into a runtime invariant. A `#[Shape('array|min:1')]`
 * already fakes and validates; this enforces the same rule on a live object, so the
 * one declaration guards the type the language cannot.
 *
 * Two tiers, mirroring {@see AssertsInvariants}:
 *
 * - Explicit: return `$this->enforceShape('prop')` from an invariant method and let
 *   `assertInvariants()` discover it, composing it with hand-written rules.
 * - Auto: call `assertShapes()` to enforce every `#[Shape]` property at once, no
 *   method to write.
 *
 * @phpstan-require-implements EnforcesInvariants
 */
trait EnforcesShapes
{
    use AssertsInvariants;

    /**
     * The invariant derived from a property's `#[Shape]`: its predicate becomes the
     * rule, the parser's phrase becomes the message, and `touches` reads the live
     * value. An `optional` shape admits null.
     */
    protected function enforceShape(string $property, HydrationPolicy $policy = HydrationPolicy::Strict, mixed $default = null): Invariant
    {
        $shape = $this->shapeFor($property);
        $parser = Shaper::parser();
        $predicate = $parser->predicate($shape->rules);

        $rule = $shape->optional !== null
            ? static fn (mixed $value): bool => $value === null || $predicate($value)
            : $predicate;

        return Invariant::make(
            rule: $rule,
            message: $this->humanize($property).' '.$parser->message($shape->rules),
            touches: [$property],
            policy: $policy,
            default: $default,
        );
    }

    /**
     * Enforce every `#[Shape]` property. The auto tier: no invariant methods needed.
     *
     * @param  list<string>|null  $only  limit to these properties, or null for all
     */
    public function assertShapes(?array $only = null): void
    {
        foreach ($this->shapedProperties() as $property) {
            if ($only !== null && ! in_array($property, $only, true)) {
                continue;
            }

            try {
                $this->enforceShape($property)->assert($this);
            } catch (StrictViolationException $e) {
                throw new InvariantViolationException($property, $e->getMessage(), $e);
            }
        }
    }

    private function shapeFor(string $property): Shape
    {
        $ref = new ReflectionClass($this);

        if ($ref->hasProperty($property)) {
            $attr = $ref->getProperty($property)->getAttributes(Shape::class)[0] ?? null;
            if ($attr !== null) {
                return $attr->newInstance();
            }
        }

        foreach ($ref->getConstructor()?->getParameters() ?? [] as $param) {
            if ($param->getName() === $property) {
                $attr = $param->getAttributes(Shape::class)[0] ?? null;
                if ($attr !== null) {
                    return $attr->newInstance();
                }
            }
        }

        throw MissingShapeException::for($property, static::class);
    }

    /** @return list<string> */
    private function shapedProperties(): array
    {
        $ref = new ReflectionClass($this);
        $names = [];

        foreach ($ref->getProperties() as $property) {
            if ($property->getAttributes(Shape::class) !== []) {
                $names[] = $property->getName();
            }
        }

        foreach ($ref->getConstructor()?->getParameters() ?? [] as $param) {
            if ($param->getAttributes(Shape::class) !== [] && ! in_array($param->getName(), $names, true)) {
                $names[] = $param->getName();
            }
        }

        return $names;
    }

    private function humanize(string $name): string
    {
        $spaced = preg_replace('/(?<!^)[A-Z]/', ' $0', $name) ?? $name;

        return strtolower(trim(str_replace(['_', '-'], ' ', $spaced)));
    }
}
