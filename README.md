# Shaper + Invariants

A bridge between [`splitstack/shaper`](../shaper) and [`splitstack/invariants`](../invariants). It does two things:

1. **Enforce `#[Shape]` as a runtime invariant.** A `#[Shape('array|min:1')]` already fakes and validates. Now it enforces too: the same declaration guards the live object, as close to a type the language cannot express as you can get.
2. **Property-test a domain model.** Shaper says what valid data looks like; your invariants say what valid data must satisfy. Fake thousands of instances, assert each against its own contract, and any disagreement is a real bug in one of them.

Requires PHP 8.4+.

## Enforcing shapes

Add `EnforcesShapes` to a class that implements `EnforcesInvariants`. Two tiers, mirroring the `AssertsInvariants` trait it builds on.

### Explicit tier

Return a shape's invariant from a method and let `assertInvariants()` discover it, alongside hand-written rules:

```php
use Splitstack\Invariants\Contracts\EnforcesInvariants;
use Splitstack\Invariants\Invariant;
use Splitstack\Shaper\Shape;
use Splitstack\ShaperInvariants\EnforcesShapes;

final class OrderEntity implements EnforcesInvariants
{
    use EnforcesShapes;

    public function __construct(
        #[Shape('email')] public readonly string $email,
        #[Shape('array|min:1')] public readonly array $itemIds,
    ) {}

    public function needsAtLeastOneItem(): Invariant
    {
        return $this->enforceShape('itemIds');
        // ~ Invariant::make(rule: fn ($v) => count($v) >= 1, touches: ['itemIds'])
        // with a default message: "item ids must be an array and must be at least 1"
    }
}

(new OrderEntity('a@b.com', []))->assertInvariants();
// InvariantViolationException: Invariant [needsAtLeastOneItem] violated: ...
```

`enforceShape()` takes an optional `policy:` and `default:`, so a shape can autocorrect or quarantine just like any other invariant.

### Auto tier

Enforce every `#[Shape]` on the class in one call, no method to write:

```php
(new OrderEntity('not-an-email', ['sku-1']))->assertShapes();
// InvariantViolationException: Invariant [email] violated: email must be a valid email address
```

Unshaped properties are left alone. An `optional` shape admits null.

## Property testing

```php
use Splitstack\ShaperInvariants\ShapeProperty;

ShapeProperty::of(OrderEntity::class)->times(1000)->check();
```

Fakes 1000 instances and asserts each one's `assertShapes()` and `assertInvariants()`. When a fake violates the contract, it throws `ShapeViolation` with the faker seed that reproduces the exact offending instance:

```php
try {
    ShapeProperty::of(Reservation::class)->check();
} catch (ShapeViolation $e) {
    Shaper::seed($e->seed);
    $offender = Shaper::make(Reservation::class); // the same failing instance
}
```

This is where the two packages check each other. If Shaper can produce data that fails an invariant, either the `#[Shape]` is looser than the invariant demands or the invariant is wrong. A `Reservation` whose two dates are faked independently, guarded by a check-in-before-check-out invariant, fails exactly this way, and that is the point.

## Development

```bash
composer test   # Pest
composer type   # PHPStan (level 6)
composer lint   # Pint
```

## License

MIT.
