<?php

namespace App\Filament\Resources\ContactMessages\Tables;

use App\Filament\Resources\ContactMessages\Actions\ContactMessageActions;
use App\Models\ContactMessage;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ViewAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class ContactMessagesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                IconColumn::make('read_at')
                    ->label('Read')
                    ->state(fn (ContactMessage $record): bool => $record->isRead())
                    ->boolean(),
                TextColumn::make('name')
                    ->searchable()
                    ->sortable()
                    ->weight(fn (ContactMessage $record): ?string => $record->isRead() ? null : 'bold'),
                TextColumn::make('email')
                    ->searchable()
                    ->copyable(),
                TextColumn::make('phone')
                    ->searchable()
                    ->placeholder('—'),
                TextColumn::make('message')
                    ->limit(60)
                    ->searchable(),
                TextColumn::make('contacted_at')
                    ->label('Contacted')
                    ->badge()
                    ->state(fn (ContactMessage $record): string => $record->hasBeenContacted()
                        ? 'Contacted '.$record->contacted_at->format('d-m-Y')
                        : 'Not yet')
                    ->color(fn (ContactMessage $record): string => $record->hasBeenContacted() ? 'success' : 'warning')
                    ->sortable(),
                TextColumn::make('follow_up_at')
                    ->label('Follow-up')
                    ->dateTime('d-m-Y H:i')
                    ->icon(Heroicon::OutlinedCalendarDays)
                    ->color(fn (ContactMessage $record): string => $record->isFollowUpOverdue() ? 'danger' : 'info')
                    ->description(fn (ContactMessage $record): ?string => $record->follow_up_note)
                    ->placeholder('—')
                    ->sortable(),
                IconColumn::make('admin_notes')
                    ->label('Note')
                    ->state(fn (ContactMessage $record): bool => filled($record->admin_notes))
                    ->icon(fn (bool $state): ?Heroicon => $state ? Heroicon::OutlinedDocumentText : null)
                    ->color('gray')
                    ->tooltip(fn (ContactMessage $record): ?string => $record->admin_notes),
                TextColumn::make('created_at')
                    ->label('Received')
                    ->dateTime('d-m-Y H:i')
                    ->sortable(),
            ])
            ->filters([
                TernaryFilter::make('contacted_at')
                    ->label('Contacted')
                    ->nullable(),
                TernaryFilter::make('follow_up_at')
                    ->label('Follow-up planned')
                    ->nullable(),
                TernaryFilter::make('read_at')
                    ->label('Read')
                    ->nullable(),
            ])
            ->recordActions([
                ViewAction::make(),
                ContactMessageActions::markAsContacted(),
                ActionGroup::make([
                    ContactMessageActions::scheduleFollowUp(),
                    ContactMessageActions::completeFollowUp(),
                    ContactMessageActions::cancelFollowUp(),
                    ContactMessageActions::editNotes(),
                    ContactMessageActions::markAsNotContacted(),
                    Action::make('markAsUnread')
                        ->label('Mark as unread')
                        ->icon(Heroicon::OutlinedEnvelope)
                        ->visible(fn (ContactMessage $record): bool => $record->isRead())
                        ->action(fn (ContactMessage $record) => $record->update(['read_at' => null])),
                    DeleteAction::make(),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
