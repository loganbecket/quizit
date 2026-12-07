<?php

namespace App\Models;

use Database\Factories\VocabularyWordFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;

/**
 * A word in a course's vocabulary list, with an optional date and memo. It can belong to
 * one of the course's units, and it stays in the course if that unit is deleted. Sets in
 * the course can include it.
 *
 * @property int $id
 * @property int $course_id
 * @property int|null $unit_id
 * @property string $term
 * @property string $definition
 * @property Carbon|null $date
 * @property string|null $memo
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['term', 'definition', 'date', 'memo', 'unit_id'])]
class VocabularyWord extends Model
{
    /** @use HasFactory<VocabularyWordFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date' => 'date',
        ];
    }

    /**
     * Get the course that the word belongs to.
     *
     * @return BelongsTo<Course, $this>
     */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /**
     * Get the unit that the word belongs to, if any.
     *
     * @return BelongsTo<Unit, $this>
     */
    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    /**
     * Get the sets that include the word.
     *
     * @return BelongsToMany<StudySet, $this>
     */
    public function studySets(): BelongsToMany
    {
        return $this->belongsToMany(StudySet::class);
    }
}
