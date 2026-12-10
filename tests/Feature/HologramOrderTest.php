<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Filament\Resources\HologramOrders\Pages\EditHologramOrder;
use App\Filament\Resources\HologramOrders\Pages\ListHologramOrders;
use App\Filament\Resources\HologramOrders\Pages\ViewHologramOrder;
use App\Filament\Resources\Orders\Pages\ViewOrder;
use App\Mail\HologramOrderReceived;
use App\Models\Customer;
use App\Models\HologramOrder;
use App\Models\HologramSize;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class HologramOrderTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Put a paid portrait order in the customer's session, as after a successful payment.
     */
    private function actAsCustomerWithPaidOrder(?Order $order = null): Order
    {
        $order ??= Order::factory()->paid()->create();

        session([
            'portrait_upload' => ['order_id' => $order->id, 'payment_complete' => true],
            'payment_complete' => true,
        ]);

        return $order;
    }

    private function largeSize(): HologramSize
    {
        return HologramSize::query()->where('width_cm', 30)->where('height_cm', 40)->sole();
    }

    /**
     * @return array<string, int|string>
     */
    private function validHologramDetails(?HologramSize $hologramSize = null): array
    {
        return [
            'hologram_size_id' => ($hologramSize ?? $this->largeSize())->id,
            'phone' => '+31 6 12345678',
            'address_line' => 'Hoofdstraat 1',
            'postal_code' => '1234 AB',
            'city' => 'Amsterdam',
        ];
    }

    public function test_the_two_original_sizes_are_in_the_database(): void
    {
        $this->assertSame(
            [['20 × 35 cm', 380000], ['30 × 40 cm', 490000]],
            HologramSize::query()->available()->get()->map(fn (HologramSize $size): array => [$size->name, $size->price_in_cents])->all(),
        );
    }

    public function test_the_success_page_has_an_order_hologram_button(): void
    {
        $this->actAsCustomerWithPaidOrder();

        $this->get(route('checkout.success'))
            ->assertOk()
            ->assertSee('Order your hologram')
            ->assertSee(route('hologram.create'), false);
    }

    public function test_the_hologram_page_shows_the_sizes_from_the_database(): void
    {
        HologramSize::factory()->create(['width_cm' => 50, 'height_cm' => 70, 'price_in_cents' => 799900, 'sort_order' => 3]);
        HologramSize::factory()->unavailable()->create(['width_cm' => 90, 'height_cm' => 90, 'sort_order' => 4]);
        $this->actAsCustomerWithPaidOrder();

        $this->get(route('hologram.create'))
            ->assertOk()
            ->assertSeeInOrder(['20 × 35 cm', '€3.800', '30 × 40 cm', '€4.900', '50 × 70 cm', '€7.999'])
            ->assertDontSee('90 × 90 cm')
            ->assertSee('Continue to payment');
    }

    public function test_choosing_a_size_leads_to_the_payment_page_without_saving_an_order_yet(): void
    {
        $this->actAsCustomerWithPaidOrder();

        $this->post(route('hologram.store'), $this->validHologramDetails())
            ->assertRedirect(route('hologram.payment'));

        $this->get(route('hologram.payment'))
            ->assertOk()
            ->assertSee('Test mode')
            ->assertSee('Hologram 30 × 40 cm')
            ->assertSee('€4.900,00')
            ->assertSee(route('hologram.payment.complete'), false)
            ->assertSee('iDEAL');

        $this->assertSame(0, HologramOrder::count());
    }

    public function test_after_paying_the_hologram_order_is_saved_in_its_own_table(): void
    {
        Mail::fake();
        config(['mail.owner_address' => 'owner@example.com']);
        $customer = Customer::factory()->create(['name' => 'Ada Lovelace', 'email' => 'ada@example.com']);
        $order = $this->actAsCustomerWithPaidOrder(Order::factory()->paid()->for($customer)->create(['name' => 'Ada Lovelace', 'email' => 'ada@example.com']));

        $this->post(route('hologram.store'), $this->validHologramDetails());

        $this->post(route('hologram.payment.complete'), ['payment_method' => 'paypal'])
            ->assertRedirect(route('checkout.success'))
            ->assertSessionHas('hologram_ordered');

        $hologramOrder = HologramOrder::sole();
        $this->assertTrue($hologramOrder->order->is($order));
        $this->assertTrue($hologramOrder->customer->is($customer));
        $this->assertSame($this->largeSize()->id, $hologramOrder->hologram_size_id);
        $this->assertSame('30 × 40 cm', $hologramOrder->size_name);
        $this->assertSame(490000, $hologramOrder->price_in_cents);
        $this->assertSame('Ada Lovelace', $hologramOrder->name);
        $this->assertSame('ada@example.com', $hologramOrder->email);
        $this->assertSame('+31 6 12345678', $hologramOrder->phone);
        $this->assertSame('Hoofdstraat 1, 1234 AB Amsterdam', $hologramOrder->full_address);
        $this->assertSame(OrderStatus::Paid, $hologramOrder->status);
        $this->assertSame(PaymentMethod::PayPal, $hologramOrder->payment_method);
        $this->assertNotNull($hologramOrder->paid_at);
        $this->assertNull(session('hologram_checkout'));

        $customer->refresh();
        $this->assertSame('+31 6 12345678', $customer->phone);
        $this->assertSame('Hoofdstraat 1', $customer->address_line);
        $this->assertSame('1234 AB', $customer->postal_code);
        $this->assertSame('Amsterdam', $customer->city);

        Mail::assertSent(HologramOrderReceived::class, fn (HologramOrderReceived $mail): bool => $mail->hasTo('owner@example.com')
            && $mail->hologramOrder->is($hologramOrder));

        $this->get(route('checkout.success'))
            ->assertSee('Hologram ordered and paid')
            ->assertSee('30 × 40 cm')
            ->assertDontSee('Order your hologram');
    }

    public function test_an_order_without_a_customer_gets_one_after_paying_for_a_hologram(): void
    {
        $order = $this->actAsCustomerWithPaidOrder(Order::factory()->paid()->create(['name' => 'Grace Hopper', 'email' => 'Grace@Example.com']));

        $this->post(route('hologram.store'), $this->validHologramDetails());
        $this->post(route('hologram.payment.complete'), ['payment_method' => 'ideal']);

        $customer = Customer::sole();
        $this->assertSame('grace@example.com', $customer->email);
        $this->assertSame('Amsterdam', $customer->city);
        $this->assertTrue($order->refresh()->customer->is($customer));
        $this->assertTrue(HologramOrder::sole()->customer->is($customer));
    }

    public function test_the_customer_can_go_back_and_sees_their_choices_again(): void
    {
        $this->actAsCustomerWithPaidOrder();
        $this->post(route('hologram.store'), $this->validHologramDetails());

        $this->get(route('hologram.create'))
            ->assertOk()
            ->assertSee('value="'.$this->largeSize()->id.'" checked', false)
            ->assertSee('value="Hoofdstraat 1"', false);
    }

    public function test_the_payment_page_needs_a_chosen_size(): void
    {
        $this->actAsCustomerWithPaidOrder();

        $this->get(route('hologram.payment'))->assertRedirect(route('hologram.create'));
        $this->post(route('hologram.payment.complete'), ['payment_method' => 'ideal'])->assertRedirect(route('hologram.create'));

        $this->assertSame(0, HologramOrder::count());
    }

    public function test_a_payment_method_must_be_chosen(): void
    {
        $this->actAsCustomerWithPaidOrder();
        $this->post(route('hologram.store'), $this->validHologramDetails());

        $this->post(route('hologram.payment.complete'), ['payment_method' => 'bitcoin'])
            ->assertSessionHasErrors('payment_method');

        $this->assertSame(0, HologramOrder::count());
    }

    public function test_a_size_that_is_hidden_before_paying_cannot_be_paid_for(): void
    {
        $this->actAsCustomerWithPaidOrder();
        $this->post(route('hologram.store'), $this->validHologramDetails());

        $this->largeSize()->update(['is_available' => false]);

        $this->post(route('hologram.payment.complete'), ['payment_method' => 'ideal'])
            ->assertRedirect(route('hologram.create'))
            ->assertSessionHasErrors('hologram_size_id');

        $this->assertSame(0, HologramOrder::count());
    }

    public function test_the_price_comes_from_the_database_not_from_the_form(): void
    {
        $this->actAsCustomerWithPaidOrder();

        $this->post(route('hologram.store'), [...$this->validHologramDetails(), 'price_in_cents' => 1]);
        $this->post(route('hologram.payment.complete'), ['payment_method' => 'ideal', 'price_in_cents' => 1]);

        $this->assertSame(490000, HologramOrder::sole()->price_in_cents);
    }

    public function test_a_changed_price_does_not_change_a_paid_hologram_order(): void
    {
        $this->actAsCustomerWithPaidOrder();
        $this->post(route('hologram.store'), $this->validHologramDetails());
        $this->post(route('hologram.payment.complete'), ['payment_method' => 'ideal']);

        $this->largeSize()->update(['price_in_cents' => 550000]);

        $this->assertSame(490000, HologramOrder::sole()->price_in_cents);
    }

    public function test_hologram_details_are_required(): void
    {
        $this->actAsCustomerWithPaidOrder();

        $this->post(route('hologram.store'), [
            'hologram_size_id' => 999,
            'phone' => 'call me',
        ])->assertSessionHasErrors(['hologram_size_id', 'phone', 'address_line', 'postal_code', 'city']);

        $this->assertNull(session('hologram_checkout'));
    }

    public function test_a_hologram_cannot_be_ordered_before_the_portrait_is_paid(): void
    {
        $this->get(route('hologram.create'))->assertRedirect(route('upload'));
        $this->post(route('hologram.store'), $this->validHologramDetails())->assertRedirect(route('upload'));
        $this->get(route('hologram.payment'))->assertRedirect(route('upload'));
        $this->post(route('hologram.payment.complete'), ['payment_method' => 'ideal'])->assertRedirect(route('upload'));

        $this->assertSame(0, HologramOrder::count());
    }

    public function test_a_hologram_cannot_be_paid_for_twice(): void
    {
        $order = $this->actAsCustomerWithPaidOrder();
        HologramOrder::factory()->for($order)->create();

        $this->get(route('hologram.create'))->assertRedirect(route('checkout.success'));
        $this->post(route('hologram.store'), $this->validHologramDetails())->assertRedirect(route('checkout.success'));
        $this->get(route('hologram.payment'))->assertRedirect(route('checkout.success'));
        $this->post(route('hologram.payment.complete'), ['payment_method' => 'ideal'])->assertRedirect(route('checkout.success'));

        $this->assertSame(1, HologramOrder::count());
    }

    public function test_after_ordering_a_hologram_the_customer_can_start_a_new_order(): void
    {
        $order = $this->actAsCustomerWithPaidOrder();
        HologramOrder::factory()->for($order)->create();

        $this->get(route('checkout.success'))
            ->assertOk()
            ->assertSee('Start a new order')
            ->assertSee(route('order.new'), false);

        $this->post(route('order.new'))->assertRedirect(route('upload'));

        $this->assertNull(session('portrait_upload'));
        $this->assertNull(session('payment_complete'));

        $this->get(route('upload'))
            ->assertOk()
            ->assertSee('name="portrait_images[]"', false);
        $this->get(route('checkout.success'))->assertRedirect(route('upload'));
        $this->get(route('hologram.create'))->assertRedirect(route('upload'));

        $this->assertModelExists($order);
        $this->assertSame(1, HologramOrder::count());
    }

    public function test_a_new_order_gets_its_own_order_number(): void
    {
        Storage::fake('local');
        $order = $this->actAsCustomerWithPaidOrder();
        HologramOrder::factory()->for($order)->create();

        $this->post(route('order.new'));
        $this->post(route('upload.submit'), [
            'portrait_images' => [UploadedFile::fake()->image('front.jpg')],
            'name' => 'Ada Lovelace',
            'email' => 'ada@example.com',
        ])->assertRedirect(route('checkout'));

        $this->assertNotSame($order->id, session('portrait_upload.order_id'));
        $this->assertSame(OrderStatus::Paid, $order->refresh()->status);
        $this->assertSame(2, Order::count());
    }

    public function test_an_admin_sees_the_hologram_orders(): void
    {
        $hologramOrders = HologramOrder::factory()->count(2)->create();

        $this->actingAs(User::factory()->create());

        $this->get('/admin/hologram-orders')->assertOk();

        Livewire::test(ListHologramOrders::class)
            ->assertCanSeeTableRecords($hologramOrders);
    }

    public function test_an_admin_sees_a_hologram_order_with_its_delivery_details(): void
    {
        $hologramOrder = HologramOrder::factory()->create(['size_name' => '30 × 40 cm', 'city' => 'Utrecht']);

        $this->actingAs(User::factory()->create());

        Livewire::test(ViewHologramOrder::class, ['record' => $hologramOrder->getRouteKey()])
            ->assertOk()
            ->assertSee('30 × 40 cm')
            ->assertSee('Utrecht');

        Livewire::test(ViewOrder::class, ['record' => $hologramOrder->order->getRouteKey()])
            ->assertOk()
            ->assertSee('30 × 40 cm');
    }

    public function test_an_admin_can_change_the_status_of_a_hologram_order(): void
    {
        $hologramOrder = HologramOrder::factory()->create();

        $this->actingAs(User::factory()->create());

        Livewire::test(EditHologramOrder::class, ['record' => $hologramOrder->getRouteKey()])
            ->fillForm(['status' => OrderStatus::InProduction->value, 'admin_notes' => 'Printing on Monday.'])
            ->call('save')
            ->assertHasNoFormErrors();

        $hologramOrder->refresh();
        $this->assertSame(OrderStatus::InProduction, $hologramOrder->status);
        $this->assertSame('Printing on Monday.', $hologramOrder->admin_notes);
    }
}
