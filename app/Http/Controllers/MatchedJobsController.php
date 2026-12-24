<?php

namespace App\Http\Controllers;

use App\Services\JobMatchService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MatchedJobsController extends Controller
{
    public function __invoke(Request $request, JobMatchService $jobMatchService): View
    {
        $candidate = $request->user();

        return view('jobs.matched', [
            'matches' => $candidate->profile_cv_text
                ? $jobMatchService->matchingJobs($candidate)
                : collect(),
            'hasProfileCv' => $candidate->profile_cv_text !== null,
        ]);
    }
}
