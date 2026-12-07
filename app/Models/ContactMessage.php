<?php

namespace App\Models;

use Database\Factories\ContactMessageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name', 'email', 'phone', 'message', 'read_at', 'contacted_at', 'follow_up_at', 'follow_up_note', 'admin_notes'])]
class ContactMessage extends Model
{
    /** @use HasFactory<ContactMessageFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'read_at' => 'datetime',
            'contacted_at' => 'datetime',
            'follow_up_at' => 'datetime',
        ];
    }

    /**
     * Only messages with a planned follow-up, earliest first.
     *
     * @param  Builder<ContactMessage>  $query
     */
    public function scopeOnAgenda(Builder $query): void
    {
        $query->whereNotNull('follow_up_at')->orderBy('follow_up_at');
    }

    public function hasFollowUp(): bool
    {
        return $this->follow_up_at !== null;
    }

    public function isFollowUpOverdue(): bool
    {
        return $this->hasFollowUp() && $this->follow_up_at->isPast() && ! $this->follow_up_at->isToday();
    }

    public function isRead(): bool
    {
        return $this->read_at !== null;
    }

    public function hasBeenContacted(): bool
    {
        return $this->contacted_at !== null;
    }
}
