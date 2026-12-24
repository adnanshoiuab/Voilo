<?php

namespace Database\Seeders;

use App\Models\Skill;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class SkillSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            'AWS',
            'Azure',
            'Docker',
            'Git',
            'Java',
            'JavaScript',
            'Kubernetes',
            'Laravel',
            'Linux',
            'MySQL',
            'Node.js',
            'PHP',
            'PostgreSQL',
            'Python',
            'React',
            'Redis',
            'SQL',
            'Tailwind CSS',
            'TypeScript',
            'Vue.js',
        ] as $name) {
            Skill::query()->updateOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name],
            );
        }
    }
}
