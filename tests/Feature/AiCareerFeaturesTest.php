<?php

namespace Tests\Feature;

use App\Models\Job;
use App\Models\Skill;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AiCareerFeaturesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_cover_letter_and_resume_drafts_are_rendered_from_local_ollama_output(): void
    {
        $candidate = User::factory()->create();
        $candidate->forceFill([
            'profile_cv_text' => 'Experienced Laravel developer with five years building web applications.',
        ])->save();
        $job = Job::factory()->create([
            'title' => 'Senior Laravel Developer',
            'description' => 'Build web applications with Laravel.',
        ]);
        Http::fake([
            'http://127.0.0.1:11434/api/chat' => Http::sequence()
                ->push([
                    'message' => [
                        'content' => json_encode([
                            'letter' => 'I am interested in the Senior Laravel Developer role and can bring relevant experience.',
                        ], JSON_THROW_ON_ERROR),
                    ],
                ])
                ->push([
                    'message' => [
                        'content' => json_encode([
                            'resume' => 'Experienced Laravel developer with five years of relevant application development experience.',
                        ], JSON_THROW_ON_ERROR),
                    ],
                ]),
        ]);

        $this->actingAs($candidate)
            ->post(route('jobs.ai.cover-letter', $job))
            ->assertOk()
            ->assertSee('Editable cover-letter draft')
            ->assertSee('I am interested in the Senior Laravel Developer role');

        $this->actingAs($candidate)
            ->post(route('jobs.ai.tailor-resume', $job))
            ->assertOk()
            ->assertSee('Editable tailored-resume draft')
            ->assertSee('five years of relevant application development experience');

        Http::assertSentCount(2);
        Http::assertSent(fn (ClientRequest $request): bool => $request->url() === 'http://127.0.0.1:11434/api/chat'
            && $request['stream'] === false
            && $request['messages'][1]['content'] !== '');
    }

    public function test_ai_tools_have_a_dedicated_page_linked_from_the_job_details(): void
    {
        $candidate = User::factory()->create();
        $candidate->forceFill(['profile_cv_text' => 'Laravel developer'])->save();
        $job = Job::factory()->create();

        $this->actingAs($candidate)
            ->get(route('jobs.show', $job))
            ->assertOk()
            ->assertSee(route('jobs.ai-tools', $job))
            ->assertSee('Explore AI Career Tools');

        $this->actingAs($candidate)
            ->get(route('jobs.ai-tools', $job))
            ->assertOk()
            ->assertSee('Under construction')
            ->assertSee('Draft a cover letter')
            ->assertSee('Tailor my resume')
            ->assertSee('Reveal skill gaps');

        auth()->logout();
        $this->get(route('jobs.ai-tools', $job))->assertRedirect(route('login'));
    }

    public function test_gap_analysis_uses_deterministic_skill_facts_and_local_ai_recommendations(): void
    {
        $candidate = User::factory()->create();
        $candidate->forceFill(['profile_cv_text' => 'Laravel developer'])->save();
        $job = Job::factory()->create();
        $laravel = Skill::query()->create(['name' => 'Laravel', 'slug' => 'laravel']);
        $docker = Skill::query()->create(['name' => 'Docker', 'slug' => 'docker']);
        $job->requiredSkills()->sync([$laravel->id, $docker->id]);
        $candidate->skills()->sync([$laravel->id]);
        Http::fake([
            'http://127.0.0.1:11434/api/chat' => Http::response([
                'message' => [
                    'content' => json_encode([
                        'recommendations' => [
                            [
                                'skill' => 'Docker',
                                'action' => 'Build and document a small Dockerized Laravel project.',
                            ],
                        ],
                    ], JSON_THROW_ON_ERROR),
                ],
            ]),
        ]);

        $this->actingAs($candidate)
            ->post(route('jobs.ai.skill-gaps', $job))
            ->assertOk()
            ->assertSee('Required skills found in your CV')
            ->assertSee('Laravel')
            ->assertSee('Docker')
            ->assertSee('Build and document a small Dockerized Laravel project.');

        Http::assertSentCount(1);
    }

    public function test_ai_tools_require_a_profile_cv_and_never_accept_external_ai_hosts(): void
    {
        $candidate = User::factory()->create();
        $job = Job::factory()->create();

        $this->actingAs($candidate)
            ->post(route('jobs.ai.cover-letter', $job))
            ->assertRedirect()
            ->assertSessionHas('error');

        $candidate->forceFill(['profile_cv_text' => 'Laravel developer with production experience.'])->save();
        config(['services.ollama.url' => 'https://api.example.com']);

        $this->actingAs($candidate)
            ->post(route('jobs.ai.cover-letter', $job))
            ->assertRedirect()
            ->assertSessionHas('error', 'Ollama must be configured on this machine; external AI endpoints are not allowed.');

        Http::assertNothingSent();
    }

    public function test_ai_routes_require_authentication_and_malformed_model_output_is_rejected(): void
    {
        $job = Job::factory()->create();
        $this->post(route('jobs.ai.cover-letter', $job))->assertRedirect(route('login'));

        $candidate = User::factory()->create();
        $candidate->forceFill(['profile_cv_text' => 'Laravel developer with production experience.'])->save();
        Http::fake([
            'http://127.0.0.1:11434/api/chat' => Http::response([
                'message' => ['content' => '{"letter":""}'],
            ]),
        ]);

        $this->actingAs($candidate)
            ->post(route('jobs.ai.cover-letter', $job))
            ->assertRedirect()
            ->assertSessionHas('error', 'Local Ollama returned invalid structured output.');
    }
}
