<x-layout>
    <x-slot name="title">AI Career Tools</x-slot>
    <section class="mx-auto max-w-5xl">
        <a href="{{ route('jobs.show', $job) }}" class="text-indigo-700 hover:underline">&larr; Back to {{ $job->title }}</a>

        <div class="mt-5 rounded-2xl bg-gradient-to-br from-indigo-950 via-indigo-800 to-violet-700 p-8 text-white shadow-lg">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <p class="text-sm font-semibold uppercase tracking-widest text-indigo-200">A little career magic is brewing</p>
                <span class="rounded-full border border-amber-200/50 bg-amber-200/15 px-3 py-1 text-sm font-semibold text-amber-100">Under construction</span>
            </div>
            <h1 class="mt-3 text-3xl font-bold md:text-4xl">AI tools for your next move</h1>
            <p class="mt-3 max-w-2xl text-indigo-100">
                Get a head start on your application for <strong class="text-white">{{ $job->title }}</strong>.
                These early-access tools run locally and put you in control of every draft.
            </p>
        </div>

        @if(! $hasProfileCv)
            <div class="mt-6 rounded-lg border border-amber-300 bg-amber-50 p-5 text-amber-950">
                <p class="font-semibold">Your first clue: add a searchable CV to unlock the tools.</p>
                <a href="{{ route('dashboard') }}" class="mt-2 inline-block font-semibold text-indigo-700 underline">Upload your CV from the dashboard</a>
            </div>
        @else
            <p class="mt-5 text-sm text-gray-600">Your profile CV is processed by the local Ollama service configured for this app. Drafts are not saved or submitted automatically.</p>

            <div class="mt-5 grid gap-4 md:grid-cols-3">
                <form method="POST" action="{{ route('jobs.ai.cover-letter', $job) }}" class="flex flex-col rounded-xl border border-indigo-100 bg-white p-5 shadow-sm">
                    @csrf
                    <h2 class="text-lg font-semibold text-gray-900">Cover letter starter</h2>
                    <p class="mt-2 flex-1 text-sm text-gray-600">Turn your experience into a tailored first draft for this role.</p>
                    <button class="mt-5 rounded-lg bg-indigo-700 px-4 py-2 font-semibold text-white transition hover:bg-indigo-800">Draft a cover letter</button>
                </form>
                <form method="POST" action="{{ route('jobs.ai.tailor-resume', $job) }}" class="flex flex-col rounded-xl border border-indigo-100 bg-white p-5 shadow-sm">
                    @csrf
                    <h2 class="text-lg font-semibold text-gray-900">Resume tailor</h2>
                    <p class="mt-2 flex-1 text-sm text-gray-600">Create an editable version that highlights relevant experience.</p>
                    <button class="mt-5 rounded-lg bg-indigo-700 px-4 py-2 font-semibold text-white transition hover:bg-indigo-800">Tailor my resume</button>
                </form>
                <form method="POST" action="{{ route('jobs.ai.skill-gaps', $job) }}" class="flex flex-col rounded-xl border border-indigo-100 bg-white p-5 shadow-sm">
                    @csrf
                    <h2 class="text-lg font-semibold text-gray-900">Skill gap clues</h2>
                    <p class="mt-2 flex-1 text-sm text-gray-600">See which required skills match and get suggestions for the gaps.</p>
                    <button class="mt-5 rounded-lg bg-indigo-700 px-4 py-2 font-semibold text-white transition hover:bg-indigo-800">Reveal skill gaps</button>
                </form>
            </div>

            @isset($coverLetterDraft)
                <div class="mt-6 rounded-xl bg-white p-5 shadow-sm">
                    <label for="cover-letter-draft" class="block font-semibold">Editable cover-letter draft</label>
                    <textarea id="cover-letter-draft" rows="12" maxlength="12000" class="mt-2 w-full rounded border p-3">{{ $coverLetterDraft }}</textarea>
                    <p class="mt-1 text-sm text-gray-600">Review and edit this text before using it. It has not been submitted.</p>
                </div>
            @endisset

            @isset($tailoredResumeDraft)
                <div class="mt-6 rounded-xl bg-white p-5 shadow-sm">
                    <label for="tailored-resume-draft" class="block font-semibold">Editable tailored-resume draft</label>
                    <textarea id="tailored-resume-draft" rows="16" maxlength="20000" class="mt-2 w-full rounded border p-3">{{ $tailoredResumeDraft }}</textarea>
                    <p class="mt-1 text-sm text-gray-600">Verify all details and edit as needed. This draft is not saved or submitted.</p>
                </div>
            @endisset

            @isset($gapRecommendations)
                <div class="mt-6 rounded-xl bg-white p-5 shadow-sm">
                    <h2 class="font-semibold">Required skills found in your CV</h2>
                    <p class="text-sm text-gray-700">{{ $match['matching_skills']->pluck('name')->join(', ') ?: 'No required skills matched yet.' }}</p>
                    <h2 class="mt-3 font-semibold">Required skills not found in your CV</h2>
                    <p class="text-sm text-gray-700">{{ $match['missing_skills']->pluck('name')->join(', ') ?: 'No missing required skills.' }}</p>
                    @if($gapRecommendations !== [])
                        <h2 class="mt-3 font-semibold">Local AI suggestions</h2>
                        <ul class="ml-6 mt-1 list-disc">
                            @foreach($gapRecommendations as $recommendation)
                                <li><strong>{{ $recommendation['skill'] }}:</strong> {{ $recommendation['action'] }}</li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            @endisset
        @endif
    </section>
</x-layout>
