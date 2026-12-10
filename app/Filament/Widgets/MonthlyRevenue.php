<?php

namespace App\Filament\Widgets;

use App\Models\HologramOrder;
use App\Models\Order;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

/**
 * Money received per calendar month, split into portrait payments (€350) and hologram payments.
 */
class MonthlyRevenue
{
    /**
     * Totals in euro cents for the given number of months, ending with the current month.
     *
     * @return array<string, array{month: CarbonImmutable, portrait: int, hologram: int, portrait_count: int, hologram_count: int}>
     */
    public static function lastMonths(int $months): array
    {
        $firstMonth = CarbonImmutable::now()->startOfMonth()->subMonths($months - 1);

        $totals = [];

        for ($month = $firstMonth; $month->lessThanOrEqualTo(CarbonImmutable::now()); $month = $month->addMonth()) {
            $totals[$month->format('Y-m')] = [
                'month' => $month,
                'portrait' => 0,
                'hologram' => 0,
                'portrait_count' => 0,
                'hologram_count' => 0,
            ];
        }

        self::addPayments($totals, Order::query()->countsAsRevenue(), 'amount_in_cents', 'portrait', $firstMonth);
        self::addPayments($totals, HologramOrder::query()->countsAsRevenue(), 'price_in_cents', 'hologram', $firstMonth);

        return $totals;
    }

    /**
     * Total in euro cents of everything received since the given moment.
     */
    public static function since(CarbonImmutable $from): int
    {
        return (int) Order::query()->countsAsRevenue()->where('paid_at', '>=', $from)->sum('amount_in_cents')
            + (int) HologramOrder::query()->countsAsRevenue()->where('paid_at', '>=', $from)->sum('price_in_cents');
    }

    public static function format(int $cents): string
    {
        return '€'.number_format($cents / 100, 0, ',', '.');
    }

    /**
     * @param  array<string, array{month: CarbonImmutable, portrait: int, hologram: int, portrait_count: int, hologram_count: int}>  $totals
     * @param  Builder<Order>|Builder<HologramOrder>  $query
     */
    private static function addPayments(array &$totals, Builder $query, string $amountColumn, string $type, CarbonImmutable $from): void
    {
        $query->where('paid_at', '>=', $from)
            ->get(['paid_at', $amountColumn])
            ->each(function (Order|HologramOrder $payment) use (&$totals, $amountColumn, $type): void {
                $monthKey = $payment->paid_at->format('Y-m');

                if (! isset($totals[$monthKey])) {
                    return;
                }

                $totals[$monthKey][$type] += (int) $payment->{$amountColumn};
                $totals[$monthKey][$type.'_count']++;
            });
    }
}
