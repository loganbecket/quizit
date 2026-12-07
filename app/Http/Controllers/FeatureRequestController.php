<?php

namespace App\Http\Controllers;

use App\Http\Requests\FeatureRequestRequest;
use App\Notifications\FeatureRequestNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Notification;
use Inertia\Inertia;

class FeatureRequestController extends Controller
{
    /**
     * Email a feature request to the app's owner, then return to the page that sent it.
     */
    public function store(FeatureRequestRequest $request): RedirectResponse
    {
        Notification::route('mail', config('services.feature_requests.to'))
            ->notify(new FeatureRequestNotification(
                $request->user(),
                $request->validated('request'),
                $request->validated('page'),
            ));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Thanks! Your request was sent.')]);

        return back();
    }
}
