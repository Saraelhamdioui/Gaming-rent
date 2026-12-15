<?php
declare(strict_types=1);

final class PremiumPricing
{
    public static function discountPercentage(
        ?int $durationDays,
        ?string $startDate,
        ?string $endDate,
        ?DateTimeImmutable $today = null
    ): int {
        $discounts = [7 => 10, 15 => 15, 30 => 20];
        if (
            $durationDays === null
            || !isset($discounts[$durationDays])
            || $startDate === null
            || $endDate === null
        ) {
            return 0;
        }

        $today ??= new DateTimeImmutable('today');
        if ($startDate > $today->format('Y-m-d') || $endDate < $today->format('Y-m-d')) {
            return 0;
        }

        return $discounts[$durationDays];
    }

    public static function discountedPriceCents(float $dailyPrice, int $discountPercentage): int
    {
        return (int) round($dailyPrice * 100 * (100 - $discountPercentage) / 100);
    }
}
