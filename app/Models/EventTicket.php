<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EventTicket extends Model
{
    protected $table = 'event_tickets';

    public $timestamps = false;

    protected $fillable = [
        'event_id',
        'name',
        'cost',
        'special_validity',
    ];

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class, 'event_id');
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(Registration::class, 'ticket_id');
    }

    public function getDescriptionAttribute(): ?string
    {
        if (empty($this->special_validity)) {
            return null;
        }

        $validity = json_decode($this->special_validity, true);
        if (!is_array($validity) || empty($validity['type'])) {
            return null;
        }

        if ($validity['type'] === 'date' && !empty($validity['date'])) {
            return 'Available until ' . Carbon::parse($validity['date'])->format('F j, Y');
        }

        if ($validity['type'] === 'amount' && isset($validity['amount'])) {
            return $validity['amount'] . ' tickets available';
        }

        return null;
    }

    public function getAvailableAttribute(): bool
    {
        if (empty($this->special_validity)) {
            return true;
        }

        $validity = json_decode($this->special_validity, true);
        if (!is_array($validity) || empty($validity['type'])) {
            return true;
        }

        if ($validity['type'] === 'date' && !empty($validity['date'])) {
            return now()->lte(Carbon::parse($validity['date']));
        }

        if ($validity['type'] === 'amount' && isset($validity['amount'])) {
            $soldCount = $this->registrations_count ?? $this->registrations()->count();
            return $soldCount < (int) $validity['amount'];
        }

        return true;
    }
}
