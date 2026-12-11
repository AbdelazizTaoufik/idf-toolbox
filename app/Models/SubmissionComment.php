<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubmissionComment extends Model
{
    protected $fillable = [
        'submission_id',
        'user_id',
        'body',
        // Included to allow tests to seed comments with explicit historical timestamps for chronological ordering validation.
        // Production code (SubmissionCommentController::store) must never pass created_at from request input.
        'created_at',
    ];

    public function submission(): BelongsTo
    {
        return $this->belongsTo(Submission::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
