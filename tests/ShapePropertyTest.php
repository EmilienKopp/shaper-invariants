<?php

declare(strict_types=1);

use Splitstack\Shaper\Shaper;
use Splitstack\ShaperInvariants\Exceptions\ShapeViolation;
use Splitstack\ShaperInvariants\ShapeProperty;
use Splitstack\ShaperInvariants\Tests\Fixtures\OrderEntity;
use Splitstack\ShaperInvariants\Tests\Fixtures\Reservation;

it('holds for a consistent entity across many fakes', function (): void {
    ShapeProperty::of(OrderEntity::class)->times(500)->check();
})->throwsNoExceptions();

it('catches a fake that violates a cross-field invariant', function (): void {
    expect(fn () => ShapeProperty::of(Reservation::class)->times(200)->check())
        ->toThrow(ShapeViolation::class, 'violated its contract');
});

it('reports a seed that reproduces the failure', function (): void {
    try {
        ShapeProperty::of(Reservation::class)->times(200)->check();
        $this->fail('expected a violation');
    } catch (ShapeViolation $e) {
        // Replaying the reported seed must rebuild the same offending instance.
        Shaper::seed($e->seed);
        $offender = Shaper::make(Reservation::class);
        Shaper::seed(null);

        expect(strtotime($offender->checkIn))->toBeGreaterThan(strtotime($offender->checkOut));
    }
});
