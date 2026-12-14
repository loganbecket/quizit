<?php

namespace App\Models;

use Database\Factories\CourseTestFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Carbon;

/**
 * A saved test that draws from any part of a course. The selection names what is in it;
 * whole units and "everything" include content that is added later. `words` holds vocabulary
 * words that were picked one by one.
 *
 * @property int $id
 * @property int $course_id
 * @property string $name
 * @property array{all?: bool, units?: list<int>, sets?: list<int>, vocabulary_units?: list<int>, vocabulary_without_unit?: bool, memos?: list<string>, words?: list<int>} $selection
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'selection'])]
class CourseTest extends Model
{
    /** @use HasFactory<CourseTestFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        static::deleting(fn (CourseTest $courseTest) => $courseTest->testAttempts()->delete());
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'selection' => 'array',
        ];
    }

    /**
     * Get the course that the test belongs to.
     *
     * @return BelongsTo<Course, $this>
     */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /**
     * Get the times that the test was taken, newest first.
     *
     * @return MorphMany<TestAttempt, $this>
     */
    public function testAttempts(): MorphMany
    {
        return $this->morphMany(TestAttempt::class, 'testable')->latest()->latest('id');
    }

    /**
     * Get the selection with every key present.
     *
     * @return array{all: bool, units: list<int>, sets: list<int>, vocabulary_units: list<int>, vocabulary_without_unit: bool, memos: list<string>, words: list<int>}
     */
    public function normalizedSelection(): array
    {
        /** @var array<string, mixed> $selection */
        $selection = $this->selection;
        $ids = fn (string $key): array => array_values(array_map(intval(...), (array) ($selection[$key] ?? [])));

        return [
            'all' => (bool) ($selection['all'] ?? false),
            'units' => $ids('units'),
            'sets' => $ids('sets'),
            'vocabulary_units' => $ids('vocabulary_units'),
            'vocabulary_without_unit' => (bool) ($selection['vocabulary_without_unit'] ?? false),
            'memos' => array_values(array_map(strval(...), (array) ($selection['memos'] ?? []))),
            'words' => $ids('words'),
        ];
    }
}
