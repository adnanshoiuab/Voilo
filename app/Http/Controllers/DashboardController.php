<?php

namespace App\Http\Controllers;

use App\Models\Job;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    // @desc Show all users job listings
    // @route GET /dashboard
    public function index(): View
    {
        // Get logged in user
        $user = Auth::user();
        $user->load('skills');

        // Get the user listings
        $jobs = Job::where('user_id', $user->id)
            ->with('applicants.user')
            ->latest()
            ->get();

        $workExperiences = $user->workExperiences;

        return view('dashboard.index', compact('user', 'jobs', 'workExperiences'));
    }
}
