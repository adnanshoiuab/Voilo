<?php

namespace App\Services;

use App\Models\Job;
use App\Models\User;
use Illuminate\Support\Collection;

class JobMatchService
{
    /**
     * @return Collection<int, array{
     *     job: Job,
     *     score: int,
     *     matching_skills: Collection,
     *     missing_skills: Collection
     * }>
     */
    public function matchingJobs(User $candidate): Collection
    {
        $candidateSkillIds = $candidate->skills()->pluck('skills.id')->all();

        return Job::query()
            ->whereHas('requiredSkills')
            ->with('requiredSkills')
            ->latest()
            ->get()
            ->map(fn (Job $job): array => $this->matchDetails($candidate, $job, $candidateSkillIds))
            ->sortByDesc('score')
            ->values();
    }

    /**
     * @return array{
     *     job: Job,
     *     score: int,
     *     matching_skills: Collection,
     *     missing_skills: Collection
     * }
     */
    public function matchDetails(User $candidate, Job $job, ?array $candidateSkillIds = null): array
    {
        $candidateSkillIds ??= $candidate->skills()->pluck('skills.id')->all();
        $requiredSkills = $job->requiredSkills;
        $matchingSkills = $requiredSkills->filter(
            fn ($skill): bool => in_array($skill->id, $candidateSkillIds, true),
        )->values();
        $matchedSkillIds = $matchingSkills->modelKeys();
        $missingSkills = $requiredSkills
            ->reject(fn ($skill): bool => in_array($skill->id, $matchedSkillIds, true))
            ->values();

        return [
            'job' => $job,
            'score' => $requiredSkills->isEmpty()
                ? 0
                : (int) round(($matchingSkills->count() / $requiredSkills->count()) * 100),
            'matching_skills' => $matchingSkills,
            'missing_skills' => $missingSkills,
        ];
    }
}
