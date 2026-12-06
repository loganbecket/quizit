<?php

namespace App\Models;

use Database\Factories\TestAttemptFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $study_set_id
 * @property int $user_id
 * @property int $correct_count
 * @property int $question_count
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['correct_count', 'question_count'])]
class TestAttempt extends Model
{
    /** @use HasFactory<TestAttemptFactory> */
    use HasFactory;

    /**
     * Get the set that was tested.
     *
     * @return BelongsTo<StudySet, $this>
     */
    public function studySet(): BelongsTo
    {
        return $this->belongsTo(StudySet::class);
    }

    /**
     * Get the user who took the test.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
