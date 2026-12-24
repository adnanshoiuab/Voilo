<?php

namespace App\Services;

use App\Models\Skill;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

class ResumeSkillMatcher
{
    /**
     * @return Collection<int, Skill>
     */
    public function syncCandidateSkills(User $candidate, string $resumeText): Collection
    {
        $matchedSkills = Skill::query()
            ->orderBy('id')
            ->get()
            ->filter(fn (Skill $skill): bool => $this->containsSkill($resumeText, $skill->name));

        $candidate->skills()->sync($matchedSkills->modelKeys());

        return $matchedSkills->values();
    }

    private function containsSkill(string $text, string $skillName): bool
    {
        $skillWords = preg_split('/\s+/', trim($skillName), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $pattern = implode('\\s+', array_map(
            static fn (string $word): string => preg_quote($word, '/'),
            $skillWords,
        ));

        return preg_match('/(?<![\p{L}\p{N}])'.$pattern.'(?![\p{L}\p{N}])/iu', $text) === 1;
    }
}
