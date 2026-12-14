<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\AvatarUpdateRequest;
use App\Support\Avatars;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class AvatarController extends Controller
{
    /**
     * Show the avatar maker.
     */
    public function edit(): Response
    {
        return Inertia::render('settings/Avatar', [
            'options' => Avatars::options(),
        ]);
    }

    /**
     * Save the user's avatar.
     */
    public function update(AvatarUpdateRequest $request): RedirectResponse
    {
        $request->user()->update(['avatar' => $request->validated()]);

        return back();
    }
}
