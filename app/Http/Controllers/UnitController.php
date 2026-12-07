<?php

namespace App\Http\Controllers;

use App\Http\Requests\UnitRequest;
use App\Models\Course;
use App\Models\Unit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class UnitController extends Controller
{
    /**
     * Add a unit to the end of a course.
     */
    public function store(UnitRequest $request, Course $course): RedirectResponse
    {
        Gate::authorize('update', $course);

        $course->units()->create([
            'name' => $request->validated('name'),
            'position' => (int) $course->units()->max('position') + 1,
        ]);

        return back();
    }

    /**
     * Rename a unit.
     */
    public function update(UnitRequest $request, Unit $unit): RedirectResponse
    {
        Gate::authorize('update', $unit->course);

        $unit->update(['name' => $request->validated('name')]);

        return back();
    }

    /**
     * Move a unit one place up or down in its course.
     */
    public function move(Request $request, Unit $unit): RedirectResponse
    {
        Gate::authorize('update', $unit->course);

        $direction = $request->validate(['direction' => ['required', Rule::in(['up', 'down'])]])['direction'];

        DB::transaction(function () use ($unit, $direction): void {
            $ids = $unit->course->units()->pluck('id')->all();
            $index = array_search($unit->id, $ids, true);

            if (! is_int($index)) {
                return;
            }

            $target = $direction === 'up' ? $index - 1 : $index + 1;

            if (! isset($ids[$target])) {
                return;
            }

            [$ids[$index], $ids[$target]] = [$ids[$target], $ids[$index]];

            foreach ($ids as $position => $id) {
                Unit::query()->whereKey($id)->update(['position' => $position + 1]);
            }
        });

        return back();
    }

    /**
     * Delete a unit. Its sets stay in the course without a unit.
     */
    public function destroy(Unit $unit): RedirectResponse
    {
        Gate::authorize('update', $unit->course);

        $unit->studySets()->update(['unit_id' => null]);
        $unit->delete();

        return back();
    }
}
