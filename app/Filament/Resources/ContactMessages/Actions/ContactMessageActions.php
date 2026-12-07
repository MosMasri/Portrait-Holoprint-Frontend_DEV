<?php

namespace App\Filament\Resources\ContactMessages\Actions;

use App\Models\ContactMessage;
use Filament\Actions\Action;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;

/**
 * Follow-up actions shared by the contact messages table and the message detail page.
 */
class ContactMessageActions
{
    public static function markAsContacted(): Action
    {
        return Action::make('markAsContacted')
            ->label('Mark as contacted')
            ->icon(Heroicon::OutlinedPhone)
            ->color('success')
            ->visible(fn (ContactMessage $record): bool => ! $record->hasBeenContacted())
            ->action(function (ContactMessage $record): void {
                $record->update([
                    'contacted_at' => now(),
                    'read_at' => $record->read_at ?? now(),
                ]);

                Notification::make()->title('Marked as contacted')->success()->send();
            });
    }

    public static function markAsNotContacted(): Action
    {
        return Action::make('markAsNotContacted')
            ->label('Undo contacted')
            ->icon(Heroicon::OutlinedArrowUturnLeft)
            ->color('gray')
            ->requiresConfirmation()
            ->modalHeading('Mark as not contacted?')
            ->visible(fn (ContactMessage $record): bool => $record->hasBeenContacted())
            ->action(fn (ContactMessage $record) => $record->update(['contacted_at' => null]));
    }

    /**
     * Put a call-back appointment ("I'll call you tomorrow") on the dashboard agenda.
     */
    public static function scheduleFollowUp(): Action
    {
        return Action::make('scheduleFollowUp')
            ->label(fn (ContactMessage $record): string => $record->hasFollowUp() ? 'Change follow-up' : 'Plan follow-up')
            ->icon(Heroicon::OutlinedCalendarDays)
            ->color('info')
            ->modalHeading(fn (ContactMessage $record): string => 'Follow-up with '.$record->name)
            ->modalDescription('The follow-up appears in the agenda on the dashboard.')
            ->modalSubmitActionLabel('Save in agenda')
            ->fillForm(fn (ContactMessage $record): array => [
                'follow_up_at' => $record->follow_up_at ?? now()->addDay()->setTime(10, 0),
                'follow_up_note' => $record->follow_up_note,
            ])
            ->schema([
                DateTimePicker::make('follow_up_at')
                    ->label('When')
                    ->required()
                    ->seconds(false)
                    ->displayFormat('d-m-Y H:i'),
                TextInput::make('follow_up_note')
                    ->label('What to do')
                    ->placeholder('For example: call back about the photos')
                    ->maxLength(255),
            ])
            ->action(function (ContactMessage $record, array $data): void {
                $record->update([
                    'follow_up_at' => $data['follow_up_at'],
                    'follow_up_note' => $data['follow_up_note'] ?: null,
                    'read_at' => $record->read_at ?? now(),
                ]);

                Notification::make()->title('Follow-up saved in the agenda')->success()->send();
            });
    }

    /**
     * The planned follow-up happened: take it off the agenda and mark the customer as contacted.
     */
    public static function completeFollowUp(): Action
    {
        return Action::make('completeFollowUp')
            ->label('Follow-up done')
            ->icon(Heroicon::OutlinedCheckCircle)
            ->color('success')
            ->visible(fn (ContactMessage $record): bool => $record->hasFollowUp())
            ->action(function (ContactMessage $record): void {
                $record->update([
                    'follow_up_at' => null,
                    'follow_up_note' => null,
                    'contacted_at' => now(),
                    'read_at' => $record->read_at ?? now(),
                ]);

                Notification::make()->title('Follow-up done, marked as contacted')->success()->send();
            });
    }

    public static function cancelFollowUp(): Action
    {
        return Action::make('cancelFollowUp')
            ->label('Remove follow-up')
            ->icon(Heroicon::OutlinedCalendar)
            ->color('gray')
            ->requiresConfirmation()
            ->modalHeading('Remove this follow-up from the agenda?')
            ->visible(fn (ContactMessage $record): bool => $record->hasFollowUp())
            ->action(fn (ContactMessage $record) => $record->update(['follow_up_at' => null, 'follow_up_note' => null]));
    }

    public static function editNotes(): Action
    {
        return Action::make('editNotes')
            ->label(fn (ContactMessage $record): string => filled($record->admin_notes) ? 'Edit note' : 'Add note')
            ->icon(Heroicon::OutlinedPencilSquare)
            ->color('gray')
            ->modalHeading(fn (ContactMessage $record): string => 'Note for '.$record->name)
            ->modalSubmitActionLabel('Save note')
            ->fillForm(fn (ContactMessage $record): array => ['admin_notes' => $record->admin_notes])
            ->schema([
                Textarea::make('admin_notes')
                    ->label('Note')
                    ->placeholder('For example: called on Monday, customer will send new photos.')
                    ->rows(6)
                    ->maxLength(5000),
            ])
            ->action(function (ContactMessage $record, array $data): void {
                $record->update(['admin_notes' => $data['admin_notes'] ?: null]);

                Notification::make()->title('Note saved')->success()->send();
            });
    }
}
