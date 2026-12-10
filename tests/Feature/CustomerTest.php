<?php

namespace Tests\Feature;

use App\Filament\Resources\Customers\Pages\EditCustomer;
use App\Filament\Resources\Customers\Pages\ListCustomers;
use App\Filament\Resources\Customers\Pages\ViewCustomer;
use App\Filament\Resources\Customers\RelationManagers\HologramOrdersRelationManager;
use App\Filament\Resources\Customers\RelationManagers\OrdersRelationManager;
use App\Models\Customer;
use App\Models\HologramOrder;
use App\Models\Order;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class CustomerTest extends TestCase
{
    use RefreshDatabase;

    private function uploadPhotos(string $name, string $email): void
    {
        $this->post(route('upload.submit'), [
            'portrait_images' => [UploadedFile::fake()->image('front.jpg')],
            'name' => $name,
            'email' => $email,
        ])->assertRedirect(route('checkout'));
    }

    public function test_uploading_photos_saves_the_customer(): void
    {
        Storage::fake('local');

        $this->uploadPhotos('Ada Lovelace', 'Ada@Example.com');

        $customer = Customer::sole();
        $this->assertSame('Ada Lovelace', $customer->name);
        $this->assertSame('ada@example.com', $customer->email);
        $this->assertTrue(Order::sole()->customer->is($customer));
    }

    public function test_a_returning_customer_is_not_saved_twice(): void
    {
        Storage::fake('local');
        $customer = Customer::factory()->withAddress()->create(['email' => 'ada@example.com']);
        Order::factory()->paid()->for($customer)->create();

        $this->uploadPhotos('Ada King', 'ada@example.com');

        $this->assertSame(1, Customer::count());
        $customer->refresh();
        $this->assertSame('Ada King', $customer->name);
        $this->assertNotNull($customer->phone);
        $this->assertSame(2, $customer->orders()->count());
    }

    public function test_a_returning_customer_sees_their_saved_address_on_the_hologram_form(): void
    {
        $customer = Customer::factory()->create(['phone' => '+31 6 99999999', 'city' => 'Utrecht']);
        $order = Order::factory()->paid()->for($customer)->create();
        session(['portrait_upload' => ['order_id' => $order->id], 'payment_complete' => true]);

        $this->get(route('hologram.create'))
            ->assertOk()
            ->assertSee('value="+31 6 99999999"', false)
            ->assertSee('value="Utrecht"', false);
    }

    public function test_an_admin_sees_the_customers(): void
    {
        $customers = Customer::factory()->withAddress()->count(2)->create();

        $this->actingAs(User::factory()->create());

        $this->get('/admin/customers')->assertOk();

        Livewire::test(ListCustomers::class)
            ->assertCanSeeTableRecords($customers)
            ->assertSee($customers->first()->phone);
    }

    public function test_an_admin_sees_a_customer_with_their_orders(): void
    {
        $customer = Customer::factory()->withAddress()->create(['city' => 'Utrecht']);
        $orders = Order::factory()->paid()->for($customer)->count(2)->create();
        $otherOrder = Order::factory()->create();

        $this->actingAs(User::factory()->create());

        Livewire::test(ViewCustomer::class, ['record' => $customer->getRouteKey()])
            ->assertOk()
            ->assertSee('Utrecht');

        Livewire::test(OrdersRelationManager::class, ['ownerRecord' => $customer, 'pageClass' => ViewCustomer::class])
            ->assertCanSeeTableRecords($orders)
            ->assertCanNotSeeTableRecords([$otherOrder]);
    }

    public function test_an_admin_can_delete_a_customer_from_the_table_and_the_orders_are_kept(): void
    {
        $customer = Customer::factory()->create();
        $otherCustomer = Customer::factory()->create();
        $order = Order::factory()->paid()->for($customer)->create();
        $hologramOrder = HologramOrder::factory()->for($order)->for($customer)->create();

        $this->actingAs(User::factory()->create());

        Livewire::test(ListCustomers::class)
            ->callAction(TestAction::make('delete')->table($customer))
            ->assertCanNotSeeTableRecords([$customer])
            ->assertCanSeeTableRecords([$otherCustomer]);

        $this->assertModelMissing($customer);
        $this->assertNull($order->refresh()->customer_id);
        $this->assertNull($hologramOrder->refresh()->customer_id);
    }

    public function test_an_admin_can_delete_a_customer_from_the_customer_page(): void
    {
        $customer = Customer::factory()->create();

        $this->actingAs(User::factory()->create());

        Livewire::test(ViewCustomer::class, ['record' => $customer->getRouteKey()])
            ->callAction('delete')
            ->assertRedirect('/admin/customers');

        $this->assertModelMissing($customer);
    }

    public function test_an_admin_can_delete_several_customers_at_once(): void
    {
        $customers = Customer::factory()->count(3)->create();

        $this->actingAs(User::factory()->create());

        Livewire::test(ListCustomers::class)
            ->selectTableRecords($customers->take(2)->pluck('id')->all())
            ->callAction(TestAction::make('delete')->table()->bulk());

        $this->assertSame([$customers->last()->id], Customer::query()->pluck('id')->all());
    }

    public function test_an_admin_sees_the_hologram_orders_of_a_customer(): void
    {
        $customer = Customer::factory()->create();
        $hologramOrders = HologramOrder::factory()->for($customer)->count(2)->create();
        $otherHologramOrder = HologramOrder::factory()->create();

        $this->actingAs(User::factory()->create());

        Livewire::test(HologramOrdersRelationManager::class, ['ownerRecord' => $customer, 'pageClass' => ViewCustomer::class])
            ->assertOk()
            ->assertSee('Hologram orders')
            ->assertCanSeeTableRecords($hologramOrders)
            ->assertCanNotSeeTableRecords([$otherHologramOrder]);
    }

    public function test_an_admin_can_edit_a_customer(): void
    {
        $customer = Customer::factory()->create();

        $this->actingAs(User::factory()->create());

        Livewire::test(EditCustomer::class, ['record' => $customer->getRouteKey()])
            ->fillForm(['phone' => '+31 20 1234567', 'city' => 'Rotterdam'])
            ->call('save')
            ->assertHasNoFormErrors();

        $customer->refresh();
        $this->assertSame('+31 20 1234567', $customer->phone);
        $this->assertSame('Rotterdam', $customer->city);
    }
}
