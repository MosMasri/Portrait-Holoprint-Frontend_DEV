<?php

namespace App\Filament\Resources\ContactMessages\Pages;

use App\Filament\Resources\ContactMessages\Actions\ContactMessageActions;
use App\Filament\Resources\ContactMessages\ContactMessageResource;
use App\Models\ContactMessage;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\ViewRecord;

class ViewContactMessage extends ViewRecord
{
    protected static string $resource = ContactMessageResource::class;

    /**
     * Opening a message marks it as read.
     */
    public function mount(int|string $record): void
    {
        parent::mount($record);

        $contactMessage = $this->getRecord();

        if ($contactMessage instanceof ContactMessage && ! $contactMessage->isRead()) {
            $contactMessage->update(['read_at' => now()]);
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            ContactMessageActions::markAsContacted(),
            ContactMessageActions::markAsNotContacted(),
            ContactMessageActions::scheduleFollowUp(),
            ContactMessageActions::completeFollowUp(),
            ContactMessageActions::cancelFollowUp(),
            ContactMessageActions::editNotes(),
            DeleteAction::make(),
        ];
    }
}
