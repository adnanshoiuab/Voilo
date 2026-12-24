<?php

namespace App\Http\Controllers;

use App\Exceptions\OllamaAssistantException;
use App\Models\Job;
use App\Services\JobMatchService;
use App\Services\OllamaAssistant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AIJobAssistantController extends Controller
{
    public function __construct(
        private OllamaAssistant $ollamaAssistant,
        private JobMatchService $jobMatchService,
    ) {}

    public function showTools(Job $job): View
    {
        $job->load('requiredSkills');

        return view('jobs.ai-tools', [
            'job' => $job,
            'hasProfileCv' => auth()->user()->profile_cv_text !== null,
        ]);
    }

    public function coverLetter(Request $request, Job $job): View|RedirectResponse
    {
        $resumeText = $request->user()->profile_cv_text;

        if (! $resumeText) {
            return back()->with('error', 'Upload a searchable profile CV before using the local AI assistant.');
        }

        try {
            $draft = $this->ollamaAssistant->draftCoverLetter($resumeText, $job);
        } catch (OllamaAssistantException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return $this->jobView($request, $job, ['coverLetterDraft' => $draft['letter']]);
    }

    public function tailorResume(Request $request, Job $job): View|RedirectResponse
    {
        $resumeText = $request->user()->profile_cv_text;

        if (! $resumeText) {
            return back()->with('error', 'Upload a searchable profile CV before using the local AI assistant.');
        }

        try {
            $draft = $this->ollamaAssistant->tailorResume($resumeText, $job);
        } catch (OllamaAssistantException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return $this->jobView($request, $job, ['tailoredResumeDraft' => $draft['resume']]);
    }

    public function analyzeGaps(Request $request, Job $job): View|RedirectResponse
    {
        $candidate = $request->user();
        $resumeText = $candidate->profile_cv_text;

        if (! $resumeText) {
            return back()->with('error', 'Upload a searchable profile CV before using the local AI assistant.');
        }

        $job->load('requiredSkills');
        $match = $this->jobMatchService->matchDetails($candidate, $job);

        if ($match['matching_skills']->isEmpty() && $match['missing_skills']->isEmpty()) {
            return back()->with('error', 'This job has no employer-required skills to analyze.');
        }

        try {
            $recommendations = $this->ollamaAssistant->recommendSkillGaps(
                $resumeText,
                $job,
                $match['missing_skills']->pluck('name')->all(),
            );
        } catch (OllamaAssistantException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return $this->jobView($request, $job, [
            'gapRecommendations' => $recommendations,
            'match' => $match,
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function jobView(Request $request, Job $job, array $data): View
    {
        $job->load('requiredSkills');
        $match = $data['match'] ?? $this->jobMatchService->matchDetails($request->user(), $job);

        return view('jobs.ai-tools', [
            'job' => $job,
            'match' => $match,
            'hasProfileCv' => $request->user()->profile_cv_text !== null,
            ...$data,
        ]);
    }
}
