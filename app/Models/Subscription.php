<?php

namespace App\Models;

use App\Models\Concerns\BelongsToInstitute;
use Illuminate\Database\Eloquent\Model;

class Subscription extends Model
{
    use BelongsToInstitute;

    protected $guarded = ['id'];

    protected $casts = [
        'trial_ends_at' => 'datetime',
        'current_period_ends_at' => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    public function institute()
    {
        return $this->belongsTo(Institute::class);
    }

    public function plan()
    {
        return $this->belongsTo(Plan::class);
    }

    public function isEntitled(): bool
    {
        if ($this->status === 'active') {
            return !$this->current_period_ends_at || $this->current_period_ends_at->isFuture();
        }

        return $this->status === 'trialing' && $this->trial_ends_at?->isFuture();
    }
}
