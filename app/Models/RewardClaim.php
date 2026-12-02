<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RewardClaim extends Model
{
    protected $fillable = ['user_id', 'announcement_id', 'claimed_at'];
    protected function casts(): array { return ['claimed_at' => 'datetime']; }
    public function announcement(): BelongsTo { return $this->belongsTo(Announcement::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
}
