<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use Tipi\Module\Newsletter\SendThrottle;

/**
 * limity wysylki chroniace skrzynke klubu przed blokada hostingu.
 */
final class NewsletterSendThrottleTest extends TestCase
{
    public function testUsesPerRunLimitWhenHourlyBudgetIsFree(): void
    {
        self::assertSame(25, SendThrottle::allowance(25, 150, 0));
    }

    public function testTrimsBatchToRemainingHourlyBudget(): void
    {
        self::assertSame(10, SendThrottle::allowance(25, 150, 140));
    }

    public function testReturnsZeroWhenHourlyLimitIsExhausted(): void
    {
        self::assertSame(0, SendThrottle::allowance(25, 150, 150));
        self::assertSame(0, SendThrottle::allowance(25, 150, 999));
    }

    public function testZeroOrNegativeHourlyLimitMeansUnlimited(): void
    {
        self::assertSame(25, SendThrottle::allowance(25, 0, 10000));
        self::assertSame(25, SendThrottle::allowance(25, -1, 10000));
    }

    public function testFallsBackToDefaultsAndCapsHugeBatches(): void
    {
        self::assertSame(SendThrottle::DEFAULT_PER_RUN, SendThrottle::allowance(0, 0, 0));
        self::assertSame(SendThrottle::MAX_PER_RUN, SendThrottle::allowance(100000, 0, 0));
    }

    public function testNegativeSentCounterCannotInflateBudget(): void
    {
        self::assertSame(25, SendThrottle::allowance(25, 150, -50));
    }

    public function testEstimateForEmptyQueue(): void
    {
        $estimate = SendThrottle::estimate(0, 25, 150);

        self::assertSame(0, $estimate['minutes']);
        self::assertStringContainsString('pusta', $estimate['label']);
    }

    public function testEstimateIsDrivenByHourlyLimitForLargeSends(): void
    {
        // 400 maili przy 150/godz. to minimum 3 godziny, mimo porcji po 25/min.
        $estimate = SendThrottle::estimate(400, 25, 150);

        self::assertSame(180, $estimate['minutes']);
        self::assertStringContainsString('3 godz.', $estimate['label']);
    }

    public function testEstimateIsDrivenByBatchSizeWhenHourlyLimitIsOff(): void
    {
        $estimate = SendThrottle::estimate(100, 25, 0);

        self::assertSame(4, $estimate['minutes']);
        self::assertSame('ok. 4 min', $estimate['label']);
    }

    public function testBlockMessageNamesTheNumbers(): void
    {
        $message = SendThrottle::describeBlock(150, 150);

        self::assertStringContainsString('150/150', $message);
    }
}
