<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class StagingSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('staging')) {
            throw new \RuntimeException('StagingSeeder hanya boleh dijalankan dengan APP_ENV=staging.');
        }

        $hasDemo = DB::table('patients')->where('profile->demo', 'sakura-demo-v1')->exists();
        if (! $hasDemo && (DB::table('patients')->exists() || DB::table('visits')->exists())) {
            throw new \RuntimeException('Data contoh hanya boleh ditambahkan ke database tanpa pasien atau kunjungan.');
        }

        $this->call(DatabaseSeeder::class);
        $this->call(DemoSeeder::class);
    }
}
