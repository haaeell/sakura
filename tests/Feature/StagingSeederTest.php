<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\StagingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StagingSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_staging_seeder_adds_demo_data_once_with_configured_password(): void
    {
        $this->app['env'] = 'staging';
        config(['app.env' => 'staging', 'staging.demo_password' => 'staging-secret-123']);

        $this->seed(StagingSeeder::class);

        $this->assertDatabaseCount('patients', 128);
        $this->assertDatabaseCount('visits', 611);
        $this->assertTrue(Hash::check('staging-secret-123', User::where('email', 'admin@sakura.test')->firstOrFail()->password));
        $this->assertTrue(User::where('email', 'superadmin@sakura.test')->firstOrFail()->isRoot());
        $this->assertSame(1, DB::table('catalog')->where('name', 'MCU Dasar (Demo)')->count());

        $this->seed(StagingSeeder::class);
        $this->assertDatabaseCount('patients', 128);
        $this->assertDatabaseCount('visits', 611);
    }

    public function test_staging_seeder_rejects_production_environment(): void
    {
        $this->app['env'] = 'production';
        config(['app.env' => 'production', 'staging.demo_password' => 'staging-secret-123']);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('APP_ENV=staging');
        (new StagingSeeder)->run();
    }

    public function test_staging_seeder_requires_a_strong_demo_password(): void
    {
        $this->app['env'] = 'staging';
        config(['app.env' => 'staging', 'staging.demo_password' => 'password']);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('DEMO_PASSWORD');
        $this->seed(StagingSeeder::class);
    }

    public function test_staging_seeder_does_not_mix_demo_patients_into_existing_data(): void
    {
        $this->app['env'] = 'staging';
        config(['app.env' => 'staging', 'staging.demo_password' => 'staging-secret-123']);
        DB::table('patients')->insert([
            'name' => 'Pasien Existing',
            'birth' => '2000-01-01',
            'sex' => 'P',
            'profile' => '{}',
        ]);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('database tanpa pasien');
        $this->seed(StagingSeeder::class);
    }
}
