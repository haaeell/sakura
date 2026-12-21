<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProductionSetupTest extends TestCase
{
    use RefreshDatabase;

    public function test_first_admin_can_be_created_without_demo_accounts(): void
    {
        $this->artisan('sakura:init-admin')
            ->expectsQuestion('Nama Super Admin', 'Admin Klinik')
            ->expectsQuestion('Username Super Admin', 'adminklinik')
            ->expectsQuestion('Email Super Admin', 'admin@klinik.test')
            ->expectsQuestion('Kata sandi (minimal 12 karakter)', 'strong-password-123')
            ->expectsQuestion('Ulangi kata sandi', 'strong-password-123')
            ->assertSuccessful();

        $admin = User::sole();
        $this->assertSame('adminklinik', $admin->username);
        $this->assertTrue($admin->isRoot());
        $this->assertTrue(Hash::check('strong-password-123', $admin->password));
        $this->assertDatabaseCount('patients', 0);
        $this->assertDatabaseCount('catalog', 0);

        $this->artisan('sakura:init-admin')->assertFailed();
        $this->assertDatabaseCount('users', 1);
    }
}
