<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Announcement extends Model
{
    protected $fillable = [
        'created_by', 'recipient_user_id', 'notification_only', 'title', 'content', 'category', 'status', 'publication_at', 'expiration_date',
        'attachment_path', 'attachment_name', 'attachment_type',
    ];

    protected function casts(): array
    {
        return ['publication_at' => 'datetime', 'expiration_date' => 'date', 'notification_only' => 'boolean'];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function recipient(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recipient_user_id');
    }

    public function claims(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(\App\Models\RewardClaim::class);
    }

    public function isVisibleToCustomers(User $user): bool
    {
        return ($this->recipient_user_id === null || (int) $this->recipient_user_id === (int) $user->id)
            && in_array($this->status, ['Published', 'Scheduled'], true)
            && (! $this->publication_at || $this->publication_at->lte(now()))
            && (! $this->expiration_date || $this->expiration_date->endOfDay()->gte(now()));
    }
}
