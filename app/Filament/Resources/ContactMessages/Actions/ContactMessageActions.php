<?php

namespace App\Filament\Resources\ContactMessages\Actions;

use App\Models\ContactMessage;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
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
