<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Filament\Widgets\MonthlyRevenue;
use App\Filament\Widgets\RevenueChart;
use App\Filament\Widgets\RevenueStats;
use App\Models\HologramOrder;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class RevenueDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-15 12:00:00');
    }

    private function portraitPaidOn(string $date, OrderStatus $status = OrderStatus::Paid): Order
    {
        return Order::factory()->create(['status' => $status, 'paid_at' => $date]);
    }

    private function hologramPaidOn(string $date, int $priceInCents, OrderStatus $status = OrderStatus::Paid): HologramOrder
    {
        return HologramOrder::factory()->create(['order_id' => null, 'status' => $status, 'paid_at' => $date, 'price_in_cents' => $priceInCents]);
    }

    public function test_revenue_is_added_up_per_month(): void
    {
        $this->portraitPaidOn('2026-12-01 09:00');
        $this->portraitPaidOn('2026-12-14 18:30');
        $this->hologramPaidOn('2026-12-10 10:00', 490000);
        $this->portraitPaidOn('2026-11-30 23:00');
        $this->hologramPaidOn('2026-11-02 10:00', 380000);

        $months = MonthlyRevenue::lastMonths(12);

        $this->assertCount(12, $months);
        $this->assertSame(['2026-01', '2026-12'], [array_key_first($months), array_key_last($months)]);
        $this->assertSame([70000, 490000, 2, 1], [$months['2026-12']['portrait'], $months['2026-12']['hologram'], $months['2026-12']['portrait_count'], $months['2026-12']['hologram_count']]);
        $this->assertSame([35000, 380000], [$months['2026-11']['portrait'], $months['2026-11']['hologram']]);
        $this->assertSame([0, 0], [$months['2026-10']['portrait'], $months['2026-10']['hologram']]);
    }

    public function test_unpaid_cancelled_and_old_payments_are_not_counted(): void
    {
        Order::factory()->create(['paid_at' => null]);
        $this->portraitPaidOn('2026-12-05', OrderStatus::Cancelled);
        $this->hologramPaidOn('2026-12-05', 490000, OrderStatus::Cancelled);
        HologramOrder::factory()->create(['order_id' => null, 'status' => OrderStatus::AwaitingPayment, 'paid_at' => null]);
        $this->portraitPaidOn('2025-12-31 23:59');
        $this->portraitPaidOn('2026-12-06', OrderStatus::Completed);

        $months = MonthlyRevenue::lastMonths(12);

        $this->assertSame(35000, $months['2026-12']['portrait']);
        $this->assertSame(0, $months['2026-12']['hologram']);
        $this->assertSame(35000, MonthlyRevenue::since(now()->toImmutable()->startOfYear()));
    }

    public function test_the_stats_show_this_month_last_month_and_this_year(): void
    {
        $this->portraitPaidOn('2026-12-03');
        $this->hologramPaidOn('2026-12-04', 490000);
        $this->portraitPaidOn('2026-11-20');
        $this->hologramPaidOn('2026-03-01', 380000);

        $this->actingAs(User::factory()->create());

        Livewire::test(RevenueStats::class)
            ->assertSee('This month (December)')
            ->assertSee('€5.250')
            ->assertSee('€350 in November')
            ->assertSee('1 × paid portrait order')
            ->assertSee('€4.900')
            ->assertSee('1 × paid hologram')
            ->assertSee('This year (2026)')
            ->assertSee('€9.400');
    }

    public function test_the_chart_has_twelve_months_with_portrait_and_hologram_amounts_in_euros(): void
    {
        $this->portraitPaidOn('2026-12-03');
        $this->hologramPaidOn('2026-12-04', 490000);

        $this->actingAs(User::factory()->create());

        $chart = Livewire::test(RevenueChart::class)
            ->assertSee('December 2026: portraits €350, holograms €4.900, total €5.250.')
            ->instance();
        $data = (fn (): array => $this->getData())->call($chart);

        $this->assertSame('Jan 2026', $data['labels'][0]);
        $this->assertSame('Dec 2026', $data['labels'][11]);
        $this->assertSame('Portrait payments (€350)', $data['datasets'][0]['label']);
        $this->assertEquals(350, $data['datasets'][0]['data'][11]);
        $this->assertSame('Hologram payments', $data['datasets'][1]['label']);
        $this->assertEquals(4900, $data['datasets'][1]['data'][11]);
        $this->assertEquals(0, $data['datasets'][1]['data'][10]);
    }

    public function test_the_dashboard_shows_the_revenue_widgets_and_the_agenda(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/admin')
            ->assertOk()
            ->assertSeeInOrder(['Money received', 'Money received per month', 'Agenda: customers to get back to'])
            ->assertDontSee('filamentphp.com')
            ->assertDontSee('fi-wi-account', false);
    }
}
