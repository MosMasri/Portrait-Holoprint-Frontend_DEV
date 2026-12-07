<?php

namespace App\Filament\Resources\ContactMessages\Schemas;

use App\Models\ContactMessage;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\HtmlString;

class ContactMessageInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Sender')
                    ->columns(3)
                    ->columnSpanFull()
                    ->schema([
                        TextEntry::make('name'),
                        TextEntry::make('email')
                            ->copyable()
                            ->url(fn (string $state): string => 'mailto:'.$state),
                        TextEntry::make('phone')
                            ->copyable()
                            ->placeholder('Not provided'),
                        TextEntry::make('created_at')
                            ->label('Received at')
                            ->dateTime('d-m-Y H:i'),
                    ]),
                Section::make('Message')
                    ->columnSpanFull()
                    ->schema([
                        TextEntry::make('message')
                            ->hiddenLabel()
                            ->prose(),
                    ]),
                Section::make('Follow-up')
                    ->columns(3)
                    ->columnSpanFull()
                    ->schema([
                        TextEntry::make('contacted_at')
                            ->label('Contacted')
                            ->badge()
                            ->state(fn (ContactMessage $record): string => $record->hasBeenContacted()
                                ? 'Contacted on '.$record->contacted_at->format('d-m-Y H:i')
                                : 'Not contacted yet')
                            ->color(fn (ContactMessage $record): string => $record->hasBeenContacted() ? 'success' : 'warning'),
                        TextEntry::make('admin_notes')
                            ->label('Note')
                            ->placeholder('No note yet')
                            ->columnSpan(2)
                            ->formatStateUsing(fn (string $state): HtmlString => new HtmlString(nl2br(e($state)))),
                    ]),
            ]);
    }
}
