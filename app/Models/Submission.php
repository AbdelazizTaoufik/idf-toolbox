<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Submission extends Model
{
    use HasUuids;

    protected $fillable = [
        'title',
        'text',
        'meeting_group_id'
    ];

    public function meetingGroup(): BelongsTo
    {
        return $this->belongsTo(MeetingGroup::class);
    }

    public function marks(): HasMany
    {
        return $this->hasMany(SubmissionMark::class);
    }

    public function activeMarks(): HasMany
    {
        return $this->marks()->whereNull('unmarked_at')->orderBy('created_at');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(SubmissionComment::class)->orderBy('created_at');
    }

    public function isMarkedBy(User $user): bool
    {
        return $this->activeMarks()->where('user_id', $user->id)->exists();
    }
}
