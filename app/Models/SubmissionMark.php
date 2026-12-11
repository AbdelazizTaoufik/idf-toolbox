<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubmissionMark extends Model
{
    protected $fillable = [
        'submission_id',
        'user_id',
        'unmarked_at',
    ];

    protected $casts = [
        'unmarked_at' => 'datetime',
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
     * Toggle the mark for the given submission/user pair.
     *
     * If an active mark (unmarked_at IS NULL) already exists, it is closed
     * by setting unmarked_at to now() and false is returned. Otherwise a
     * new row is created and true is returned.
     *
     * @return bool true if the submission is now marked, false if it is now unmarked
     */
    public static function toggleFor(Submission $submission, User $user): bool
    {
        $active = static::query()
            ->where('submission_id', $submission->id)
            ->where('user_id', $user->id)
            ->whereNull('unmarked_at')
            ->first();

        if ($active) {
            $active->update(['unmarked_at' => now()]);

            return false;
        }

        static::create([
            'submission_id' => $submission->id,
            'user_id' => $user->id,
        ]);

        return true;
    }
}
