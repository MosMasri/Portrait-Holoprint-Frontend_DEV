<?php

namespace App\Filament\Widgets;

use Filament\Support\RawJs;
use Filament\Widgets\ChartWidget;

/**
 * Money received per month over the last 12 months, split into portrait and hologram payments.
 */
class RevenueChart extends ChartWidget
{
    protected static ?int $sort = 2;

    protected static bool $isLazy = false;

    protected ?string $pollingInterval = null;

    protected int|string|array $columnSpan = 'full';

    protected ?string $heading = 'Money received per month';

    protected ?string $description = 'Last 12 months, by payment date. Cancelled orders are not counted.';

    protected ?string $maxHeight = '320px';

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getData(): array
    {
        $months = MonthlyRevenue::lastMonths(12);

        return [
            'labels' => array_map(fn (array $month): string => $month['month']->format('M Y'), array_values($months)),
            'datasets' => [
                [
                    'label' => 'Portrait payments (€350)',
                    'data' => array_map(fn (array $month): float => $month['portrait'] / 100, array_values($months)),
                    'backgroundColor' => '#257de0',
                    'hoverBackgroundColor' => '#1f6bc2',
                    'borderColor' => '#ffffff',
                    'borderWidth' => ['top' => 2],
                    'borderRadius' => 4,
                    'borderSkipped' => 'bottom',
                    'maxBarThickness' => 32,
                ],
                [
                    'label' => 'Hologram payments',
                    'data' => array_map(fn (array $month): float => $month['hologram'] / 100, array_values($months)),
                    'backgroundColor' => '#f47230',
                    'hoverBackgroundColor' => '#d95f20',
                    'borderColor' => '#ffffff',
                    'borderWidth' => ['top' => 2],
                    'borderRadius' => 4,
                    'borderSkipped' => 'bottom',
                    'maxBarThickness' => 32,
                ],
            ],
        ];
    }

    /**
     * The same numbers as text, for screen readers.
     */
    public function getChartAssistiveContent(): string
    {
        return collect(MonthlyRevenue::lastMonths(12))
            ->map(fn (array $month): string => $month['month']->format('F Y').': portraits '.MonthlyRevenue::format($month['portrait'])
                .', holograms '.MonthlyRevenue::format($month['hologram'])
                .', total '.MonthlyRevenue::format($month['portrait'] + $month['hologram']).'.')
            ->implode(' ');
    }

    protected function getOptions(): RawJs
    {
        return RawJs::make(<<<'JS'
            {
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: { position: 'top', align: 'start', labels: { boxWidth: 12, boxHeight: 12, useBorderRadius: true, borderRadius: 3 } },
                    tooltip: {
                        callbacks: {
                            label: (context) => ` ${context.dataset.label}: €${context.parsed.y.toLocaleString('nl-NL')}`,
                            footer: (items) => `Total: €${items.reduce((total, item) => total + item.parsed.y, 0).toLocaleString('nl-NL')}`,
                        },
                    },
                },
                scales: {
                    x: { stacked: true, grid: { display: false } },
                    y: {
                        stacked: true,
                        beginAtZero: true,
                        border: { display: false },
                        grid: { color: 'rgba(127, 127, 127, 0.15)' },
                        ticks: { callback: (value) => `€${Number(value).toLocaleString('nl-NL')}`, maxTicksLimit: 6 },
                    },
                },
            }
        JS);
    }
}
