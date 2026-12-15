<?php

namespace Tests\Unit;

use App\Services\MeterCalculator;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class MeterCalculatorTest extends TestCase
{
    public function test_simulated_and_progressive_tariffs(): void
    {
        $calculator = new MeterCalculator;
        $this->assertSame(25, $calculator->consumption(1275, 1250, 6));
        $this->assertSame(125000, $calculator->estimate(25, ['fixed_fee' => 0, 'blocks' => [['up_to' => null, 'price' => 5000]]]));
        $this->assertSame(132000, $calculator->estimate(25, ['fixed_fee' => 2000, 'blocks' => [['up_to' => 10, 'price' => 4000], ['up_to' => null, 'price' => 6000]]]));
        $this->assertNull($calculator->estimate(25, null));
    }

    public function test_decreasing_stand_is_not_zero_consumption(): void
    {
        $this->expectException(ValidationException::class);
        (new MeterCalculator)->consumption(1249, 1250, 6);
    }

    public function test_register_capacity_is_enforced(): void
    {
        $this->expectException(ValidationException::class);
        (new MeterCalculator)->consumption(1000000, 1250, 6);
    }

    public function test_anomaly_requires_enough_nonzero_history_and_strict_threshold(): void
    {
        $calculator = new MeterCalculator;
        $this->assertSame('unavailable', $calculator->flags(80, [20, 20])['analysis']);
        $this->assertSame('unavailable', $calculator->flags(80, [0, 0, 0])['analysis']);
        $this->assertSame('normal', $calculator->flags(40, [20, 20, 20])['analysis']);
        $this->assertSame('high', $calculator->flags(60, [20, 21, 19])['analysis']);
    }
}
