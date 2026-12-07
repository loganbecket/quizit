<?php

namespace App\Http\Controllers;

use App\Http\Requests\StarRequest;
use App\Models\StarredTerm;
use App\Support\DeckItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class StarController extends Controller
{
    /**
     * Star or unstar some of the user's own terms.
     */
    public function store(StarRequest $request): JsonResponse
    {
        $user = $request->user();
        $starred = $request->boolean('starred');
        /** @var list<string> $keys */
        $keys = $request->validated('items');

        $items = array_map(function (string $key) use ($user): DeckItem {
            $item = DeckItem::findForUser($user, $key);
            abort_if($item === null, 404);

            return $item;
        }, array_values(array_unique($keys)));

        DB::transaction(function () use ($items, $user, $starred): void {
            foreach ($items as $item) {
                StarredTerm::set($user, $item, $starred);
            }
        });

        return response()->json(['starred' => $starred]);
    }
}
