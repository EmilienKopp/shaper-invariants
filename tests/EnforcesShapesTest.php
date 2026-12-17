<?php

declare(strict_types=1);

use Splitstack\Invariants\Exceptions\InvariantViolationException;
use Splitstack\ShaperInvariants\Exceptions\MissingShapeException;
use Splitstack\ShaperInvariants\Tests\Fixtures\OrderEntity;
use Splitstack\ShaperInvariants\Tests\Fixtures\Profile;

it('enforces a shape as a discovered invariant (explicit tier)', function (): void {
    $bad = new OrderEntity('a@b.com', [], 3);

    expect(fn () => $bad->assertInvariants())
        ->toThrow(InvariantViolationException::class, 'needsAtLeastOneItem');
});

it('passes when the explicit shape holds', function (): void {
    $ok = new OrderEntity('a@b.com', ['sku-1'], 3);

    $ok->assertInvariants();
})->throwsNoExceptions();

it('enforces every shape at once (auto tier)', function (): void {
    $bad = new OrderEntity('not-an-email', ['sku-1'], 3);

    expect(fn () => $bad->assertShapes())
        ->toThrow(InvariantViolationException::class, 'email');
});

it('auto tier passes for a wholly valid entity', function (): void {
    (new OrderEntity('a@b.com', ['sku-1'], 3))->assertShapes();
})->throwsNoExceptions();

it('derives a human message from the property and its rules', function (): void {
    try {
        (new OrderEntity('a@b.com', ['sku-1'], 99))->assertShapes();
    } catch (InvariantViolationException $e) {
        expect($e->getMessage())->toContain('quantity must be an integer and must be between 1 and 5');

        return;
    }

    $this->fail('expected a violation');
});

it('admits null for an optional shape', function (): void {
    (new Profile('alice', null))->assertShapes();
})->throwsNoExceptions();

it('still enforces an optional shape when a value is present', function (): void {
    $bad = new Profile('alice', 'not-an-email');

    expect(fn () => $bad->assertShapes())
        ->toThrow(InvariantViolationException::class, 'recovery email');
});

it('ignores unshaped properties in the auto tier', function (): void {
    // loginCount has no #[Shape]; assertShapes must not touch it.
    (new Profile('alice', null, loginCount: -999))->assertShapes();
})->throwsNoExceptions();

it('throws when asked to enforce a property with no shape', function (): void {
    $profile = new class('x', null) extends Profile
    {
        public function enforceMissing(): void
        {
            $this->enforceShape('loginCount');
        }
    };

    expect(fn () => $profile->enforceMissing())->toThrow(MissingShapeException::class);
});
