<?php

namespace App\Filament\Widgets;

use Carbon\CarbonImmutable;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/**
 * Money received this month: portrait payments, hologram payments and the total.
 */
class RevenueStats extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected static bool $isLazy = false;

    protected ?string $pollingInterval = null;

    protected ?string $heading = 'Money received';

    protected function getStats(): array
    {
        $months = MonthlyRevenue::lastMonths(2);
        [$lastMonth, $thisMonth] = array_values($months);

        $thisMonthTotal = $thisMonth['portrait'] + $thisMonth['hologram'];
        $lastMonthTotal = $lastMonth['portrait'] + $lastMonth['hologram'];
        $isUp = $thisMonthTotal >= $lastMonthTotal;

        return [
            Stat::make('This month ('.$thisMonth['month']->format('F').')', MonthlyRevenue::format($thisMonthTotal))
                ->description(MonthlyRevenue::format($lastMonthTotal).' in '.$lastMonth['month']->format('F'))
                ->descriptionIcon($isUp ? Heroicon::ArrowTrendingUp : Heroicon::ArrowTrendingDown)
                ->color($isUp ? 'success' : 'danger'),
            Stat::make('Portrait payments this month', MonthlyRevenue::format($thisMonth['portrait']))
                ->description($thisMonth['portrait_count'].' × paid portrait order')
                ->icon(Heroicon::OutlinedCamera),
            Stat::make('Hologram payments this month', MonthlyRevenue::format($thisMonth['hologram']))
                ->description($thisMonth['hologram_count'].' × paid hologram')
                ->icon(Heroicon::OutlinedCube),
            Stat::make('This year ('.CarbonImmutable::now()->year.')', MonthlyRevenue::format(MonthlyRevenue::since(CarbonImmutable::now()->startOfYear())))
                ->description('Portraits and holograms together')
                ->icon(Heroicon::OutlinedBanknotes),
        ];
    }
}
