<x-layout>
    <x-slot name="title">Matched Jobs</x-slot>
    <section class="max-w-6xl mx-auto">
        <h1 class="text-3xl font-bold mb-6">Jobs matched to your CV</h1>

        @if(! $hasProfileCv)
            <div class="bg-white rounded-lg shadow-md p-6">
                <p class="text-gray-700">Upload a searchable PDF or DOCX in your dashboard to see jobs matched to your skills.</p>
                <a href="{{ route('dashboard') }}" class="text-blue-700 underline mt-3 inline-block">Open dashboard</a>
            </div>
        @elseif($matches->isEmpty())
            <div class="bg-white rounded-lg shadow-md p-6">
                <p class="text-gray-700">No jobs with required skills match your CV yet.</p>
            </div>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach($matches as $match)
                    <article class="rounded-lg shadow-md bg-white p-5">
                        <div class="flex justify-between items-start gap-3">
                            <h2 class="text-xl font-semibold">{{ $match['job']->title }}</h2>
                            <span class="shrink-0 rounded-full bg-green-100 text-green-800 px-3 py-1 font-semibold">{{ $match['score'] }}% Match</span>
                        </div>
                        <p class="text-sm text-gray-600 mt-1">{{ $match['job']->company_name }} · {{ $match['job']->city }}, {{ $match['job']->state }}</p>
                        <p class="text-gray-700 mt-3">{{ \Illuminate\Support\Str::limit($match['job']->description, 140) }}</p>
                        <div class="mt-4">
                            <p class="font-semibold text-sm">Matching skills</p>
                            <p class="text-sm text-gray-700">{{ $match['matching_skills']->pluck('name')->join(', ') ?: 'No matching required skills' }}</p>
                        </div>
                        <a href="{{ route('jobs.show', $match['job']) }}" class="mt-4 block text-center px-4 py-2 rounded border text-indigo-700 bg-indigo-100 hover:bg-indigo-200">View job</a>
                    </article>
                @endforeach
            </div>
        @endif
    </section>
</x-layout>
