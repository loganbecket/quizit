<?php

namespace App\Http\Controllers;

use App\Http\Requests\StudyEventRequest;
use App\Http\Requests\TermLevelRequest;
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

    /**
     * Set how well the student knows a term by hand, such as to undo a mistaken
     * "still learning". The term starts over at that level, and later answers still move it.
     */
    public function level(TermLevelRequest $request): JsonResponse
    {
        $user = $request->user();
        $item = DeckItem::findForUser($user, $request->string('item')->toString());
        abort_if($item === null, 404);
        $level = $request->string('level')->toString();

        StudyEvent::create([
            'user_id' => $user->id,
            'card_id' => $item->cardId,
            'vocabulary_word_id' => $item->vocabularyWordId,
            'source' => 'manual',
            'correct' => in_array($level, ['familiar', 'known'], true),
            'level' => $level,
        ]);

        $knowledge = TermKnowledge::forItems($user, [$item])[$item->key];

        return response()->json(['knowledge' => ['score' => $knowledge['score'], 'level' => $knowledge['level']]]);
    }
}
