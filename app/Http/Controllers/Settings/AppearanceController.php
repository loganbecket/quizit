<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\AppearanceUpdateRequest;
use App\Support\BackgroundDesigns;
use App\Support\Themes;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class AppearanceController extends Controller
{
    /**
     * Show the appearance settings page.
     */
    public function edit(): Response
    {
        return Inertia::render('settings/Appearance', [
            'themes' => Themes::options(),
            'designs' => BackgroundDesigns::options(),
        ]);
    }

    /**
     * Save the user's color theme or background design.
     */
    public function update(AppearanceUpdateRequest $request): RedirectResponse
    {
        $request->user()->update($request->validated());

        return back();
    }
}
