<?php

namespace Tests\Feature;

use App\Models\Job;
use App\Models\Skill;
use App\Models\User;
use App\Services\JobMatchService;
use App\Services\ResumeSkillMatcher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

class CvMatchingWorkflowsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_candidate_can_upload_private_docx_cv_and_extract_taxonomy_skills(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        $candidate = User::factory()->create();
        $laravel = Skill::query()->create(['name' => 'Laravel', 'slug' => 'laravel']);
        $php = Skill::query()->create(['name' => 'PHP', 'slug' => 'php']);
        $file = $this->createDocxUpload('Experienced Laravel and PHP developer.');

        try {
            $this->actingAs($candidate)
                ->put(route('profile.update'), [
                    'name' => $candidate->name,
                    'email' => $candidate->email,
                    'profile_cv' => $file,
                ])
                ->assertRedirect(route('dashboard'));
        } finally {
            @unlink($file->getPathname());
        }

        $candidate->refresh();
        $this->assertSame('Experienced Laravel and PHP developer.', $candidate->profile_cv_text);
        $this->assertEqualsCanonicalizing(
            [$laravel->id, $php->id],
            $candidate->skills()->pluck('skills.id')->all(),
        );
        Storage::disk('local')->assertExists($candidate->profile_cv_path);
        Storage::disk('public')->assertMissing($candidate->profile_cv_path);

        $this->get(route('profiles.show', $candidate))
            ->assertOk()
            ->assertDontSee('Experienced Laravel and PHP developer.')
            ->assertDontSee($candidate->profile_cv_path);
    }

    public function test_candidate_can_upload_private_pdf_cv_and_extract_taxonomy_skills(): void
    {
        Storage::fake('local');
        $candidate = User::factory()->create();
        $laravel = Skill::query()->create(['name' => 'Laravel', 'slug' => 'laravel']);
        $pdf = $this->createPdfUpload('Experienced Laravel and PHP developer.');

        try {
            $this->actingAs($candidate)
                ->put(route('profile.update'), [
                    'name' => $candidate->name,
                    'email' => $candidate->email,
                    'profile_cv' => $pdf,
                ])
                ->assertRedirect(route('dashboard'));
        } finally {
            @unlink($pdf->getPathname());
        }

        $candidate->refresh();
        $this->assertSame('Experienced Laravel and PHP developer.', $candidate->profile_cv_text);
        $this->assertTrue($candidate->skills()->whereKey($laravel->id)->exists());
        Storage::disk('local')->assertExists($candidate->profile_cv_path);
    }

    public function test_candidate_can_remove_private_profile_cv_and_clear_extracted_skills(): void
    {
        Storage::fake('local');
        $candidate = User::factory()->create();
        $skill = Skill::query()->create(['name' => 'PHP', 'slug' => 'php']);
        $path = 'profile-cvs/'.$candidate->id.'/resume.pdf';
        Storage::disk('local')->put($path, 'private');
        $candidate->profile_cv_path = $path;
        $candidate->profile_cv_text = 'PHP developer';
        $candidate->save();
        $candidate->skills()->attach($skill);

        $this->actingAs($candidate)
            ->put(route('profile.update'), [
                'name' => $candidate->name,
                'email' => $candidate->email,
                'remove_profile_cv' => '1',
            ])
            ->assertRedirect(route('dashboard'));

        $this->assertNull($candidate->fresh()->profile_cv_path);
        $this->assertNull($candidate->fresh()->profile_cv_text);
        $this->assertFalse($candidate->fresh()->skills()->exists());
        Storage::disk('local')->assertMissing($path);
    }

    public function test_skill_matching_accepts_variable_whitespace_in_multiword_skill_names(): void
    {
        $candidate = User::factory()->create();
        $skill = Skill::query()->create(['name' => 'Tailwind CSS', 'slug' => 'tailwind-css']);

        $matches = app(ResumeSkillMatcher::class)->syncCandidateSkills(
            $candidate,
            "Experienced with Tailwind\t CSS.",
        );

        $this->assertSame([$skill->id], $matches->modelKeys());
        $this->assertTrue($candidate->skills()->whereKey($skill->id)->exists());
    }

    public function test_matched_jobs_use_required_skill_percentage_and_skip_jobs_without_requirements(): void
    {
        $candidate = User::factory()->create();
        $candidate->profile_cv_text = 'PHP and Laravel experience';
        $candidate->save();

        $laravel = Skill::query()->create(['name' => 'Laravel', 'slug' => 'laravel']);
        $php = Skill::query()->create(['name' => 'PHP', 'slug' => 'php']);
        $react = Skill::query()->create(['name' => 'React', 'slug' => 'react']);
        app(ResumeSkillMatcher::class)->syncCandidateSkills($candidate, $candidate->profile_cv_text);

        $topMatch = Job::factory()->create(['title' => 'Laravel Engineer']);
        $topMatch->requiredSkills()->sync([$laravel->id, $php->id, $react->id]);
        $zeroMatch = Job::factory()->create(['title' => 'React Specialist']);
        $zeroMatch->requiredSkills()->sync([$react->id]);
        Job::factory()->create(['title' => 'No requirements']);

        $this->actingAs($candidate)
            ->get(route('matched-jobs.index'))
            ->assertOk()
            ->assertSee('67% Match')
            ->assertSee('Laravel Engineer')
            ->assertSee('Laravel, PHP')
            ->assertSee('0% Match')
            ->assertSee('React Specialist')
            ->assertDontSee('No requirements');

        $this->assertSame(
            [$topMatch->id, $zeroMatch->id],
            app(JobMatchService::class)
                ->matchingJobs($candidate)
                ->pluck('job')
                ->pluck('id')
                ->all(),
        );
    }

    public function test_job_owner_can_select_controlled_required_skills(): void
    {
        $owner = User::factory()->create();
        $skill = Skill::query()->create(['name' => 'Docker', 'slug' => 'docker']);

        $this->actingAs($owner)
            ->post(route('jobs.store'), [
                'title' => 'Platform Engineer',
                'description' => 'Build platform services.',
                'salary' => 100000,
                'job_type' => 'Full-Time',
                'remote' => 1,
                'city' => 'Albany',
                'state' => 'NY',
                'contact_email' => 'hiring@example.com',
                'company_name' => 'Example Co',
                'required_skills' => [$skill->id],
            ])
            ->assertRedirect(route('jobs.index'));

        $job = Job::query()->where('title', 'Platform Engineer')->sole();
        $this->assertTrue($job->requiredSkills()->whereKey($skill->id)->exists());
    }

    public function test_unreadable_or_scanned_profile_cv_is_rejected_without_storage(): void
    {
        Storage::fake('local');
        $candidate = User::factory()->create();
        $file = $this->createDocxUpload('');

        try {
            $this->actingAs($candidate)
                ->from(route('dashboard'))
                ->put(route('profile.update'), [
                    'name' => $candidate->name,
                    'email' => $candidate->email,
                    'profile_cv' => $file,
                ])
                ->assertRedirect(route('dashboard'))
                ->assertSessionHasErrors('profile_cv');
        } finally {
            @unlink($file->getPathname());
        }

        $this->assertNull($candidate->fresh()->profile_cv_path);
        Storage::disk('local')->assertDirectoryEmpty('profile-cvs/'.$candidate->id);
    }

    /**
     * @throws \RuntimeException
     */
    private function createDocxUpload(string $text): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'voilo-docx-');
        if ($path === false) {
            throw new \RuntimeException('Unable to create a temporary DOCX file.');
        }

        $archive = new ZipArchive;
        if ($archive->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('Unable to create a DOCX archive.');
        }

        $safeText = htmlspecialchars($text, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $archive->addFromString(
            'word/document.xml',
            '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                .'<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
                .'<w:body><w:p><w:r><w:t>'.$safeText.'</w:t></w:r></w:p></w:body></w:document>',
        );
        $archive->addFromString(
            '[Content_Types].xml',
            '<?xml version="1.0" encoding="UTF-8"?>'
                .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
                .'<Override PartName="/word/document.xml" '
                .'ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>'
                .'</Types>',
        );
        $archive->close();

        return new UploadedFile(
            $path,
            'resume.docx',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            null,
            true,
        );
    }

    /**
     * @throws \RuntimeException
     */
    private function createPdfUpload(string $text): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'voilo-pdf-');
        if ($path === false) {
            throw new \RuntimeException('Unable to create a temporary PDF file.');
        }

        $escapedText = str_replace(
            ['\\', '(', ')'],
            ['\\\\', '\\(', '\\)'],
            $text,
        );
        $content = 'BT /F1 12 Tf 72 720 Td ('.$escapedText.') Tj ET';
        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Resources << /Font << /F1 4 0 R >> >> /Contents 5 0 R >>',
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
            '<< /Length '.strlen($content)." >>\nstream\n".$content."\nendstream",
        ];
        $pdf = "%PDF-1.4\n";
        $offsets = [];

        foreach ($objects as $index => $object) {
            $objectNumber = $index + 1;
            $offsets[] = strlen($pdf);
            $pdf .= $objectNumber." 0 obj\n".$object."\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $pdf .= "xref\n0 6\n0000000000 65535 f \n";
        foreach ($offsets as $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }
        $pdf .= "trailer\n<< /Size 6 /Root 1 0 R >>\nstartxref\n".$xrefOffset."\n%%EOF\n";

        if (file_put_contents($path, $pdf) === false) {
            throw new \RuntimeException('Unable to write the temporary PDF file.');
        }

        return new UploadedFile($path, 'resume.pdf', 'application/pdf', null, true);
    }
}
