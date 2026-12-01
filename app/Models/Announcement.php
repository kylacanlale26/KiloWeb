<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Announcement extends Model
{
    protected $fillable = [
        'created_by', 'title', 'content', 'category', 'status', 'publication_at', 'expiration_date',
        'attachment_path', 'attachment_name', 'attachment_type',
    ];

    protected function casts(): array
    {
        return ['publication_at' => 'datetime', 'expiration_date' => 'date'];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function isVisibleToCustomers(): bool
    {
        return in_array($this->status, ['Published', 'Scheduled'], true)
            && (! $this->publication_at || $this->publication_at->lte(now()))
            && (! $this->expiration_date || $this->expiration_date->endOfDay()->gte(now()));
    }
}
