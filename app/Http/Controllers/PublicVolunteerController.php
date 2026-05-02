<?php

namespace App\Http\Controllers;

use App\Models\Campaign;
use Illuminate\View\View;

class PublicVolunteerController extends Controller
{
    public function register(string $slug): View
    {
        $campaign = Campaign::where('slug', $slug)
            ->where('status', 'active')
            ->firstOrFail();

        return view('public.volunteers.register', compact('campaign'));
    }

    public function schedule(string $slug): View
    {
        $campaign = Campaign::where('slug', $slug)
            ->where('status', 'active')
            ->firstOrFail();

        return view('public.volunteers.schedule', compact('campaign'));
    }
}
