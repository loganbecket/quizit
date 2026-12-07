<?php

namespace App\Models;

use Database\Factories\CourseFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property string $name
 * @property string|null $description
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'description'])]
class Course extends Model
{
    /** @use HasFactory<CourseFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        // Saved tests and vocabulary go with the course, so their test history goes too.
        static::deleting(function (Course $course): void {
            $course->testAttempts()->delete();
            $course->tests()->each(fn (CourseTest $courseTest) => $courseTest->delete());
        });
    }

    /**
     * Get the user who owns the course.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the course's units in their saved order.
     *
     * @return HasMany<Unit, $this>
     */
    public function units(): HasMany
    {
        return $this->hasMany(Unit::class)->orderBy('position')->orderBy('id');
    }

    /**
     * Get the sets in the course.
     *
     * @return HasMany<StudySet, $this>
     */
    public function studySets(): HasMany
    {
        return $this->hasMany(StudySet::class);
    }

    /**
     * Get the course's vocabulary words in the order that they were added.
     *
     * @return HasMany<VocabularyWord, $this>
     */
    public function vocabularyWords(): HasMany
    {
        return $this->hasMany(VocabularyWord::class)->orderBy('id');
    }

    /**
     * Get the course's saved tests.
     *
     * @return HasMany<CourseTest, $this>
     */
    public function tests(): HasMany
    {
        return $this->hasMany(CourseTest::class)->orderBy('name');
    }

    /**
     * Get the practice tests taken on the course's vocabulary, newest first.
     *
     * @return MorphMany<TestAttempt, $this>
     */
    public function testAttempts(): MorphMany
    {
        return $this->morphMany(TestAttempt::class, 'testable')->latest()->latest('id');
    }
}
