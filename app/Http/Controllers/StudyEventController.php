<?php

namespace App\Http\Controllers;

use App\Http\Requests\StudyEventRequest;
use App\Models\StudyEvent;
use App\Support\DeckItem;
use App\Support\TermKnowledge;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class StudyEventController extends Controller
{
    /**
     * Record how the student did on some terms in flashcards or learn mode, and return how
     * well they know each term now.
     */
    public function store(StudyEventRequest $request): JsonResponse
    {
        $user = $request->user();
        /** @var list<array{item: string, source: string, kind?: string|null, correct: bool}> $events */
        $events = $request->validated('events');
        $items = [];

        foreach ($events as $event) {
            $item = DeckItem::findForUser($user, $event['item']);
            abort_if($item === null, 404);
            $items[$item->key] = $item;
        }

        DB::transaction(function () use ($events, $items, $user): void {
            foreach ($events as $event) {
                StudyEvent::record($user, $items[$event['item']], $event['source'], $event['kind'] ?? null, (bool) $event['correct']);
            }
        });

        $knowledge = collect(TermKnowledge::forItems($user, $items))
            ->map(fn (array $entry): array => ['score' => $entry['score'], 'level' => $entry['level']]);

        return response()->json(['knowledge' => $knowledge]);
    }
}
