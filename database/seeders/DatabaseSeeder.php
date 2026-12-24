<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        foreach ([
            'applicants',
            'job_user_bookmarks',
            'saved_searches',
            'work_experiences',
            'weekly_job_digest_deliveries',
            'skill_user',
            'job_skill',
            'job_listings',
            'users',
        ] as $table) {
            DB::table($table)->delete();
        }

        $this->call(TestUserSeeder::class);
        $this->call(RandomUserSeeder::class);
        $this->call(JobSeeder::class);
        $this->call(BookmarkSeeder::class);
        $this->call(SkillSeeder::class);

    }
}
