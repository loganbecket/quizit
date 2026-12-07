<?php

namespace App\Models;

use Database\Factories\TestAttemptFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $testable_type
 * @property int $testable_id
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
     * Get what was tested: a set, a saved course test, or a course's vocabulary.
     *
     * @return MorphTo<Model, $this>
     */
    public function testable(): MorphTo
    {
        return $this->morphTo();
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

    /**
     * Get the answers to each question of the test.
     *
     * @return HasMany<TestAttemptAnswer, $this>
     */
    public function answers(): HasMany
    {
        return $this->hasMany(TestAttemptAnswer::class);
    }
}
