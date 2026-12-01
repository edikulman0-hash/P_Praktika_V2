<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class OrganizerSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('organizers')
            ->where('email', 'demo1@worldskills.org')
            ->update(['password_hash' => Hash::make('demopass1')]);

        DB::table('organizers')
            ->where('email', 'demo2@worldskills.org')
            ->update(['password_hash' => Hash::make('demopass2')]);
    }
}
