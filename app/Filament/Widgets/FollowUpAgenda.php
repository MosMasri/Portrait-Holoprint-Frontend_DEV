<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\ContactMessages\Actions\ContactMessageActions;
use App\Filament\Resources\ContactMessages\ContactMessageResource;
use App\Models\ContactMessage;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

/**
 * Dashboard agenda with the customers the admin promised to get back to.
 */
class FollowUpAgenda extends TableWidget
{
    protected static ?int $sort = 3;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'Agenda: customers to get back to';

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => ContactMessage::query()->onAgenda())
            ->paginated([5, 10, 25])
            ->defaultPaginationPageOption(10)
            ->recordUrl(fn (ContactMessage $record): string => ContactMessageResource::getUrl('view', ['record' => $record]))
            ->emptyStateIcon(Heroicon::OutlinedCalendarDays)
            ->emptyStateHeading('Nothing planned')
            ->emptyStateDescription('Use "Plan follow-up" on a contact message to put it here.')
            ->columns([
                TextColumn::make('follow_up_at')
                    ->label('When')
                    ->dateTime('D d-m-Y H:i')
                    ->weight('bold')
                    ->color(fn (ContactMessage $record): string => $record->isFollowUpOverdue() ? 'danger' : ($record->follow_up_at->isToday() ? 'warning' : 'info'))
                    ->description(fn (ContactMessage $record): string => match (true) {
                        $record->isFollowUpOverdue() => 'Overdue',
                        $record->follow_up_at->isToday() => 'Today',
                        $record->follow_up_at->isTomorrow() => 'Tomorrow',
                        default => $record->follow_up_at->diffForHumans(),
                    }),
                TextColumn::make('name')
                    ->label('Customer')
                    ->description(fn (ContactMessage $record): ?string => $record->phone),
                TextColumn::make('email')
                    ->copyable(),
                TextColumn::make('follow_up_note')
                    ->label('What to do')
                    ->placeholder('—')
                    ->wrap(),
            ])
            ->recordActions([
                ContactMessageActions::completeFollowUp(),
                ActionGroup::make([
                    Action::make('open')
                        ->label('Open message')
                        ->icon(Heroicon::OutlinedEye)
                        ->url(fn (ContactMessage $record): string => ContactMessageResource::getUrl('view', ['record' => $record])),
                    ContactMessageActions::scheduleFollowUp(),
                    ContactMessageActions::cancelFollowUp(),
                ]),
            ]);
    }
}
