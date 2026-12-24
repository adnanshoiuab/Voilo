<?php

namespace App\Http\Controllers;

use App\Exceptions\ResumeExtractionException;
use App\Models\User;
use App\Services\ResumeSkillMatcher;
use App\Services\ResumeTextExtractor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function __construct(
        private ResumeTextExtractor $resumeTextExtractor,
        private ResumeSkillMatcher $resumeSkillMatcher,
    ) {}

    // @desc    Update profile info
    // @route   PUT /profile
    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        $validatedData = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'avatar' => 'nullable|image|mimes:jpeg,jpg,png,gif|max:2048',
            'headline' => ['nullable', 'string', 'max:255'],
            'bio' => ['nullable', 'string', 'max:5000'],
            'github_url' => ['nullable', 'url', 'max:255'],
            'portfolio_url' => ['nullable', 'url', 'max:255'],
            'profile_is_public' => ['sometimes', 'boolean'],
            'profile_cv' => ['nullable', 'file', 'mimes:pdf,docx', 'extensions:pdf,docx', 'max:5120'],
            'remove_profile_cv' => ['sometimes', 'boolean'],
        ]);

        $profileCvText = null;
        if ($request->hasFile('profile_cv')) {
            try {
                $profileCvText = $this->resumeTextExtractor->extract($request->file('profile_cv'));
            } catch (ResumeExtractionException $exception) {
                throw ValidationException::withMessages(['profile_cv' => $exception->getMessage()]);
            }
        }

        $user->fill($validatedData);
        $user->profile_is_public = $request->boolean('profile_is_public');

        if ($request->hasFile('avatar')) {
            if ($user->avatar) {
                Storage::disk('public')->delete($user->avatar);
            }

            $user->avatar = $request->file('avatar')->store('avatars', 'public');
        }

        $previousProfileCvPath = $user->profile_cv_path;
        if ($request->hasFile('profile_cv')) {
            $profileCvPath = $request->file('profile_cv')->storeAs(
                'profile-cvs/'.$user->id,
                Str::uuid().'.'.Str::lower($request->file('profile_cv')->getClientOriginalExtension()),
                'local',
            );

            if ($profileCvPath === false) {
                throw new \RuntimeException('The profile CV could not be stored.');
            }

            $user->profile_cv_path = $profileCvPath;
            $user->profile_cv_text = $profileCvText;
        } elseif ($request->boolean('remove_profile_cv')) {
            $user->profile_cv_path = null;
            $user->profile_cv_text = null;
        }

        $user->save();

        if ($request->hasFile('profile_cv') || $request->boolean('remove_profile_cv')) {
            if ($previousProfileCvPath !== null && $previousProfileCvPath !== $user->profile_cv_path) {
                Storage::disk('local')->delete($previousProfileCvPath);
            }

            $this->resumeSkillMatcher->syncCandidateSkills($user, $user->profile_cv_text ?? '');
        }

        return redirect()->route('dashboard')->with('success', 'Profile info updated!');
    }

    public function show(User $user): View
    {
        abort_unless($user->profile_is_public || auth()->id() === $user->id, 404);

        $user->load('workExperiences');

        return view('profiles.show', ['candidate' => $user]);
    }
}
