<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubmissionCommentView extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'submission_id',
        'user_id',
        'viewed_at',
    ];

    protected $casts = [
        'viewed_at' => 'datetime',
    ];

    public function submission(): BelongsTo
    {
        return $this->belongsTo(Submission::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Record that the given user viewed the given submission's comments now,
     * returning the previous viewed_at value (or null on the very first visit).
     */
    public static function markViewed(Submission $submission, User $user): ?\Carbon\Carbon
    {
        $existing = static::query()
            ->where('submission_id', $submission->id)
            ->where('user_id', $user->id)
            ->first();

        $previous = $existing?->viewed_at;

        static::updateOrCreate(
            ['submission_id' => $submission->id, 'user_id' => $user->id],
            ['viewed_at' => now()]
        );

        return $previous;
    }
}
