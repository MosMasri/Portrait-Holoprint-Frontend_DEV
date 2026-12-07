<?php

namespace Tests\Feature;

use App\Filament\Resources\ContactMessages\Pages\ListContactMessages;
use App\Filament\Resources\ContactMessages\Pages\ViewContactMessage;
use App\Filament\Widgets\FollowUpAgenda;
use App\Models\ContactMessage;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ContactMessageTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_contact_page_is_shown_with_a_form(): void
    {
        $this->get(route('contact'))
            ->assertOk()
            ->assertSee('Ask us')
            ->assertSee('name="phone"', false)
            ->assertSee('name="message"', false);
    }

    public function test_a_customer_can_send_a_contact_message(): void
    {
        $this->post(route('contact.submit'), [
            'name' => 'Ada Lovelace',
            'email' => 'ada@example.com',
            'phone' => '+31 6 12345678',
            'message' => 'Can I send a photo with two people?',
        ])->assertRedirect(route('contact'))->assertSessionHas('contact_message_sent');

        $contactMessage = ContactMessage::sole();
        $this->assertSame('Ada Lovelace', $contactMessage->name);
        $this->assertSame('ada@example.com', $contactMessage->email);
        $this->assertSame('+31 6 12345678', $contactMessage->phone);
        $this->assertSame('Can I send a photo with two people?', $contactMessage->message);
        $this->assertNull($contactMessage->read_at);
    }

    public function test_the_phone_number_is_optional(): void
    {
        $this->post(route('contact.submit'), [
            'name' => 'Ada Lovelace',
            'email' => 'ada@example.com',
            'message' => 'Hello!',
        ])->assertSessionHasNoErrors();

        $this->assertNull(ContactMessage::sole()->phone);
    }

    public function test_invalid_contact_details_are_rejected(): void
    {
        $this->post(route('contact.submit'), [
            'name' => '',
            'email' => 'not-an-email',
            'phone' => 'call me maybe',
            'message' => '',
        ])->assertSessionHasErrors(['name', 'email', 'phone', 'message']);

        $this->assertSame(0, ContactMessage::count());
    }

    public function test_an_admin_can_see_the_contact_messages(): void
    {
        $contactMessages = ContactMessage::factory()->count(2)->create();

        $this->actingAs(User::factory()->create());

        $this->get('/admin/contact-messages')->assertOk();

        Livewire::test(ListContactMessages::class)
            ->assertCanSeeTableRecords($contactMessages);
    }

    public function test_opening_a_contact_message_marks_it_as_read(): void
    {
        $contactMessage = ContactMessage::factory()->create(['message' => 'Is shipping included?']);

        $this->actingAs(User::factory()->create());

        Livewire::test(ViewContactMessage::class, ['record' => $contactMessage->getRouteKey()])
            ->assertOk()
            ->assertSee('Is shipping included?');

        $this->assertTrue($contactMessage->refresh()->isRead());
    }

    public function test_an_admin_can_mark_a_message_as_contacted_from_the_table(): void
    {
        $contactMessage = ContactMessage::factory()->create();

        $this->actingAs(User::factory()->create());

        Livewire::test(ListContactMessages::class)
            ->callAction(TestAction::make('markAsContacted')->table($contactMessage));

        $contactMessage->refresh();
        $this->assertTrue($contactMessage->hasBeenContacted());
        $this->assertTrue($contactMessage->isRead());
    }

    public function test_an_admin_can_undo_contacted_on_the_message_page(): void
    {
        $contactMessage = ContactMessage::factory()->contacted()->create();

        $this->actingAs(User::factory()->create());

        Livewire::test(ViewContactMessage::class, ['record' => $contactMessage->getRouteKey()])
            ->assertActionHidden('markAsContacted')
            ->callAction('markAsNotContacted');

        $this->assertFalse($contactMessage->refresh()->hasBeenContacted());
    }

    public function test_an_admin_can_add_a_note_to_a_message(): void
    {
        $contactMessage = ContactMessage::factory()->create();

        $this->actingAs(User::factory()->create());

        Livewire::test(ViewContactMessage::class, ['record' => $contactMessage->getRouteKey()])
            ->callAction('editNotes', data: ['admin_notes' => "Called on Monday.\nWill send new photos."])
            ->assertHasNoFormErrors()
            ->assertSee('Called on Monday.');

        $this->assertSame("Called on Monday.\nWill send new photos.", $contactMessage->refresh()->admin_notes);
    }

    public function test_an_admin_can_change_a_note_from_the_table(): void
    {
        $contactMessage = ContactMessage::factory()->create(['admin_notes' => 'Old note']);

        $this->actingAs(User::factory()->create());

        Livewire::test(ListContactMessages::class)
            ->callAction(TestAction::make('editNotes')->table($contactMessage), data: ['admin_notes' => 'New note']);

        $this->assertSame('New note', $contactMessage->refresh()->admin_notes);
    }

    public function test_an_admin_can_plan_a_follow_up_on_the_message_page(): void
    {
        $contactMessage = ContactMessage::factory()->create();

        $this->actingAs(User::factory()->create());

        Livewire::test(ViewContactMessage::class, ['record' => $contactMessage->getRouteKey()])
            ->callAction('scheduleFollowUp', data: [
                'follow_up_at' => '2026-12-14 10:00',
                'follow_up_note' => 'Call back about the photos',
            ])
            ->assertHasNoFormErrors()
            ->assertSee('Call back about the photos');

        $contactMessage->refresh();
        $this->assertSame('2026-12-14 10:00', $contactMessage->follow_up_at->format('Y-m-d H:i'));
        $this->assertSame('Call back about the photos', $contactMessage->follow_up_note);
    }

    public function test_a_follow_up_needs_a_date(): void
    {
        $contactMessage = ContactMessage::factory()->create();

        $this->actingAs(User::factory()->create());

        Livewire::test(ListContactMessages::class)
            ->callAction(TestAction::make('scheduleFollowUp')->table($contactMessage), data: ['follow_up_at' => null])
            ->assertHasFormErrors(['follow_up_at' => 'required']);

        $this->assertFalse($contactMessage->refresh()->hasFollowUp());
    }

    public function test_the_dashboard_agenda_shows_planned_follow_ups_in_date_order(): void
    {
        $nextWeek = ContactMessage::factory()->withFollowUp(now()->addWeek(), 'Send a price quote')->create();
        $tomorrow = ContactMessage::factory()->withFollowUp(now()->addDay())->create();
        $withoutFollowUp = ContactMessage::factory()->create();

        $this->actingAs(User::factory()->create());

        $this->get('/admin')->assertOk()->assertSee('Agenda: customers to get back to');

        Livewire::test(FollowUpAgenda::class)
            ->assertCanSeeTableRecords([$tomorrow, $nextWeek], inOrder: true)
            ->assertCanNotSeeTableRecords([$withoutFollowUp])
            ->assertSee('Send a price quote');
    }

    public function test_finishing_a_follow_up_removes_it_from_the_agenda(): void
    {
        $contactMessage = ContactMessage::factory()->withFollowUp()->create();

        $this->actingAs(User::factory()->create());

        Livewire::test(FollowUpAgenda::class)
            ->callAction(TestAction::make('completeFollowUp')->table($contactMessage))
            ->assertCanNotSeeTableRecords([$contactMessage]);

        $contactMessage->refresh();
        $this->assertFalse($contactMessage->hasFollowUp());
        $this->assertNull($contactMessage->follow_up_note);
        $this->assertTrue($contactMessage->hasBeenContacted());
    }

    public function test_a_follow_up_can_be_removed_without_marking_contacted(): void
    {
        $contactMessage = ContactMessage::factory()->withFollowUp()->create();

        $this->actingAs(User::factory()->create());

        Livewire::test(ViewContactMessage::class, ['record' => $contactMessage->getRouteKey()])
            ->callAction('cancelFollowUp');

        $contactMessage->refresh();
        $this->assertFalse($contactMessage->hasFollowUp());
        $this->assertFalse($contactMessage->hasBeenContacted());
    }

    public function test_guests_cannot_see_contact_messages_in_the_admin_panel(): void
    {
        $this->get('/admin/contact-messages')->assertRedirect('/admin/login');
    }
}
