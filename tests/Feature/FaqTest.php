<?php

namespace Tests\Feature;

use App\Filament\Resources\Faqs\Pages\CreateFaq;
use App\Filament\Resources\Faqs\Pages\EditFaq;
use App\Filament\Resources\Faqs\Pages\ListFaqs;
use App\Models\Faq;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class FaqTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_original_questions_are_in_the_database(): void
    {
        $this->assertSame(
            ['What kind of photos should I send?', 'What happens after I pay?', 'When do I receive my GIF?'],
            Faq::query()->visibleOnWebsite()->pluck('question')->all(),
        );
    }

    public function test_the_faq_page_shows_published_questions_in_order(): void
    {
        Faq::query()->delete();
        Faq::factory()->create(['question' => 'Second question?', 'sort_order' => 2]);
        Faq::factory()->create(['question' => 'First question?', 'sort_order' => 1, 'answer' => 'The first answer.']);
        Faq::factory()->hidden()->create(['question' => 'Hidden question?']);

        $this->get(route('faq'))
            ->assertOk()
            ->assertSeeInOrder(['First question?', 'The first answer.', 'Second question?'])
            ->assertDontSee('Hidden question?');
    }

    public function test_the_faq_page_still_works_without_questions(): void
    {
        Faq::query()->delete();

        $this->get(route('faq'))->assertOk()->assertSee('Send us a message');
    }

    public function test_an_admin_can_see_the_questions(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/admin/faqs')->assertOk();

        Livewire::test(ListFaqs::class)
            ->assertCanSeeTableRecords(Faq::all());
    }

    public function test_an_admin_can_add_a_question_at_the_bottom(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(CreateFaq::class)
            ->fillForm([
                'question' => 'Do you ship abroad?',
                'answer' => 'Yes, we ship across Europe.',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $faq = Faq::query()->where('question', 'Do you ship abroad?')->sole();
        $this->assertTrue($faq->is_published);
        $this->assertSame(Faq::query()->max('sort_order'), $faq->sort_order);

        $this->get(route('faq'))->assertSee('Do you ship abroad?')->assertSee('Yes, we ship across Europe.');
    }

    public function test_an_admin_can_change_a_question_and_its_answer(): void
    {
        $faq = Faq::query()->firstOrFail();

        $this->actingAs(User::factory()->create());

        Livewire::test(EditFaq::class, ['record' => $faq->getRouteKey()])
            ->fillForm([
                'question' => 'Which photos work best?',
                'answer' => 'Sharp, well-lit portraits.',
                'is_published' => true,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $faq->refresh();
        $this->assertSame('Which photos work best?', $faq->question);
        $this->assertSame('Sharp, well-lit portraits.', $faq->answer);
    }

    public function test_a_question_and_answer_are_required(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(CreateFaq::class)
            ->fillForm(['question' => '', 'answer' => ''])
            ->call('create')
            ->assertHasFormErrors(['question' => 'required', 'answer' => 'required']);
    }

    public function test_guests_cannot_manage_questions(): void
    {
        $this->get('/admin/faqs')->assertRedirect('/admin/login');
    }
}
