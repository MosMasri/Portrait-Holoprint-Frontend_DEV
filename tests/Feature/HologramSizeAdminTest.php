<?php

namespace Tests\Feature;

use App\Filament\Resources\HologramSizes\Pages\CreateHologramSize;
use App\Filament\Resources\HologramSizes\Pages\EditHologramSize;
use App\Filament\Resources\HologramSizes\Pages\ListHologramSizes;
use App\Models\HologramOrder;
use App\Models\HologramSize;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class HologramSizeAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
    }

    public function test_an_admin_sees_the_hologram_sizes(): void
    {
        $this->get('/admin/hologram-sizes')->assertOk();

        Livewire::test(ListHologramSizes::class)
            ->assertCanSeeTableRecords(HologramSize::all())
            ->assertSee('20 × 35 cm')
            ->assertSee('€3,800.00');
    }

    public function test_an_admin_can_add_a_size_in_euros(): void
    {
        Livewire::test(CreateHologramSize::class)
            ->fillForm([
                'width_cm' => 50,
                'height_cm' => 70,
                'price_in_cents' => '6250.50',
                'is_available' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $hologramSize = HologramSize::query()->where('width_cm', 50)->sole();
        $this->assertSame(70, $hologramSize->height_cm);
        $this->assertSame(625050, $hologramSize->price_in_cents);
        $this->assertSame(3, $hologramSize->sort_order);
        $this->assertSame('50 × 70 cm', $hologramSize->name);
    }

    public function test_an_admin_can_change_a_price(): void
    {
        $hologramSize = HologramSize::query()->where('width_cm', 20)->sole();

        Livewire::test(EditHologramSize::class, ['record' => $hologramSize->getRouteKey()])
            ->assertSchemaStateSet(['price_in_cents' => '3800.00'])
            ->fillForm(['price_in_cents' => '3950'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame(395000, $hologramSize->refresh()->price_in_cents);
    }

    public function test_a_size_needs_dimensions_and_a_price(): void
    {
        Livewire::test(CreateHologramSize::class)
            ->fillForm(['width_cm' => null, 'height_cm' => 0, 'price_in_cents' => null])
            ->call('create')
            ->assertHasFormErrors(['width_cm' => 'required', 'height_cm', 'price_in_cents' => 'required']);
    }

    public function test_an_admin_can_hide_a_size_from_the_website(): void
    {
        $hologramSize = HologramSize::query()->where('width_cm', 20)->sole();

        Livewire::test(ListHologramSizes::class)
            ->call('updateTableColumnState', 'is_available', (string) $hologramSize->getKey(), false);

        $this->assertFalse($hologramSize->refresh()->is_available);
        $this->assertFalse(HologramSize::query()->available()->get()->contains($hologramSize));
    }

    public function test_deleting_a_size_keeps_the_size_on_existing_orders(): void
    {
        $hologramSize = HologramSize::query()->where('width_cm', 20)->sole();
        $hologramOrder = HologramOrder::factory()->for($hologramSize)->create();

        Livewire::test(ListHologramSizes::class)
            ->callAction(TestAction::make('delete')->table($hologramSize));

        $this->assertModelMissing($hologramSize);
        $hologramOrder->refresh();
        $this->assertNull($hologramOrder->hologram_size_id);
        $this->assertSame('20 × 35 cm', $hologramOrder->size_name);
        $this->assertSame(380000, $hologramOrder->price_in_cents);
    }
}
