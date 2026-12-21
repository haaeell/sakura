<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\AccessSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $_ENV['DEMO_PASSWORD'] = 'local-test-secret';
        $this->seed();
    }

    private function account($name): User
    {
        return User::whereUsername($name)->firstOrFail();
    }

    private function role($key): Role
    {
        return Role::where('legacy_key', $key)->firstOrFail();
    }

    private function createStaff(string $name, array $roles): User
    {
        $this->postJson('/users', ['name' => $name, 'username' => $name, 'email' => "$name@staff.test", 'password' => 'temporary-12345', 'password_confirmation' => 'temporary-12345', 'roles' => $roles, 'active' => 1])->assertOk();

        return $this->account($name);
    }

    public function test_temporary_password_sessions_and_reset(): void
    {
        $root = $this->account('superadmin');
        $this->actingAs($root);
        $staff = $this->createStaff('sinta', [$this->role('perawat')->id]);
        $this->assertTrue(Hash::check('temporary-12345', $staff->password));
        $this->post('/logout');
        $this->post('/login', ['email' => 'sinta', 'password' => 'temporary-12345'])->assertRedirect('/password');
        $this->get('/')->assertRedirect('/password');
        $this->getJson('/users')->assertForbidden();
        $this->post('/password', ['current_password' => 'temporary-12345', 'password' => 'personal-12345', 'password_confirmation' => 'personal-12345'])->assertRedirect('/');
        $this->get('/')->assertOk()->assertSee('Perawat')->assertDontSee('Role & Permission');
        $this->assertNotNull($staff->refresh()->last_login_at);
        $this->assertNotNull($staff->last_login_ip);
        $this->post('/logout');
        $this->post('/login', ['email' => $staff->email, 'password' => 'personal-12345'])->assertRedirect('/');
        $this->actingAs($root)->postJson("/users/$staff->id/password", ['password' => 'temporary-77777', 'password_confirmation' => 'temporary-77777'])->assertOk();
        $this->actingAs($staff)->get('/')->assertForbidden();
        $this->assertGuest();
        $this->post('/login', ['email' => 'sinta', 'password' => 'temporary-77777'])->assertRedirect('/password');
        $this->actingAs($root)->postJson("/users/$staff->id/active", ['active' => 0])->assertOk();
        $this->actingAs($staff)->get('/')->assertForbidden();
        $this->post('/login', ['email' => 'sinta', 'password' => 'temporary-77777'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertStringNotContainsString('temporary-', json_encode(DB::table('events')->get()));
    }

    public function test_access_changes_are_immediate_scoped_and_audited(): void
    {
        $root = $this->account('superadmin');
        $this->actingAs($root)->postJson('/roles', ['name' => 'Kepala Lab', 'active' => 1])->assertOk();
        $role = Role::whereName('Kepala Lab')->firstOrFail();
        $grants = ['dashboard.view', 'dashboard.statistics', 'patients.view', 'laboratory.view', 'laboratory.create', 'laboratory.update'];
        $this->postJson("/roles/$role->id/permissions", ['permissions' => $grants, 'revision' => 'none'])->assertOk();
        $a = $this->createStaff('andi', [$role->id]);
        $b = $this->createStaff('budi', [$role->id, $this->role('farmasi')->id]);
        $this->post('/daftar', ['name' => 'Pasien Uji', 'birth' => '1990-06-01', 'sex' => 'P', 'type' => 'Umum', 'items' => [1], 'pharmacy' => 'on'])->assertRedirect('/kunjungan/1');
        $this->post('/daftar', ['patient_id' => 1, 'type' => 'Umum', 'items' => [93]])->assertRedirect('/kunjungan/2');
        $this->actingAs($a)->get('/')->assertRedirect('/password');
        $a->forceFill(['must_change_password' => false])->save();
        $b->forceFill(['must_change_password' => false])->save();
        $this->actingAs($a)->get('/kunjungan/2')->assertForbidden();
        $this->get('/kunjungan/1')->assertOk()->assertSee('Simpan draft')->assertDontSee('Selesaikan pemeriksaan')->assertDontSee('Pelayanan obat');
        $this->get('/kunjungan/1?print=1')->assertForbidden();
        $this->get('/foto/3')->assertForbidden();
        $this->post('/tugas/2', ['status' => 'Draft', 'version' => 0])->assertForbidden();
        $this->post('/tugas/1', ['status' => 'Selesai', 'version' => 0, 'd' => ['p1' => '123.4567']])->assertForbidden();
        $this->post('/tugas/1', ['status' => 'Draft', 'version' => 0, 'd' => ['p1' => '123.4567']])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('task_versions', ['author' => $a->id, 'task_id' => 1]);
        $this->actingAs($b)->get('/kunjungan/1')->assertSee('Pelayanan obat');
        $this->post('/tugas/1', ['status' => 'Draft', 'version' => 0])->assertStatus(409);
        $stamp = $this->getJson('/session/status')->assertOk()->json('stamp');
        $role->revokePermissionTo('laboratory.view');
        $this->assertNotSame($stamp, $this->getJson('/session/status')->assertOk()->json('stamp'));
        $this->get('/kunjungan/1')->assertOk()->assertDontSee('Hemoglobin');
        $this->actingAs($a)->get('/kunjungan/1')->assertForbidden();
        $role->givePermissionTo('laboratory.view');
        $this->get('/kunjungan/1')->assertOk();
        $this->actingAs($root)->postJson("/roles/$role->id", ['name' => 'Supervisor Lab', 'active' => 0])->assertOk();
        $this->actingAs($a)->get('/')->assertForbidden();
        $this->actingAs($root)->deleteJson("/roles/$role->id")->assertUnprocessable();
        $this->assertStringNotContainsString('123.4567', json_encode(DB::table('events')->get()));
        $this->assertDatabaseHas('events', ['user_id' => $a->id, 'action' => 'Input hasil', 'roles' => 'Kepala Lab']);
    }

    public function test_admin_boundaries_and_idempotent_seeding(): void
    {
        $root = $this->account('superadmin');
        $this->actingAs($root);
        $this->deleteJson('/roles/'.$this->role('superadmin')->id)->assertForbidden();
        $this->postJson('/users/'.$root->id.'/active', ['active' => 0])->assertForbidden();
        $this->postJson('/roles', ['name' => 'Salinan', 'copy' => $this->role('lab')->id, 'active' => 1])->assertOk();
        $copy = Role::whereName('Salinan')->firstOrFail();
        $this->assertTrue($copy->hasPermissionTo('laboratory.complete'));
        $this->deleteJson('/roles/'.$copy->id)->assertOk();
        $admin = $this->account('admin');
        $this->actingAs($admin)->get('/activity')->assertForbidden();
        $this->get('/roles')->assertForbidden();
        $this->get('/users')->assertForbidden();
        $this->get('/master?users=1')->assertForbidden();
        $this->role('admin')->givePermissionTo(['roles.view', 'roles.assign-permission', 'users.view', 'users.assign-role', 'users.update', 'users.reset-password']);
        $this->role('admin')->revokePermissionTo('reports.export');
        $this->seed(AccessSeeder::class);
        $this->get('/laporan?format=csv')->assertForbidden();
        $this->postJson('/users/'.$root->id.'/password', ['password' => 'temporary-33333', 'password_confirmation' => 'temporary-33333'])->assertForbidden();
        $this->postJson('/roles/'.$this->role('admin')->id.'/permissions', ['revision' => 'none'])->assertForbidden();
        $this->postJson('/users/'.$this->account('dokter')->id, ['roles' => [$this->role('superadmin')->id], 'username' => 'new', 'name' => 'New', 'email' => 'new@staff.test'])->assertForbidden();
        $this->actingAs($this->account('dokter'))->get('/daftar')->assertForbidden();
    }

    public function test_login_throttling_and_closed_registration(): void
    {
        $this->get('/register')->assertNotFound();
        for ($i = 0; $i < 8; $i++) {
            $this->post('/login', ['email' => 'sinta', 'password' => 'invalid'])->assertSessionHasErrors('email');
        }
        $this->post('/login', ['email' => 'sinta', 'password' => 'invalid'])->assertStatus(429);
        $this->assertGuest();
    }

    public function test_reseeding_preserves_account_identity_role_changes_and_report_permissions(): void
    {
        $admin = $this->account('admin');
        $password = $admin->password;
        $admin->forceFill(['email' => 'personal@staff.test', 'username' => 'personal'])->save();
        $role = $this->role('admin');
        $role->revokePermissionTo('reports.print');
        $role->update(['name' => 'Pendaftaran']);
        $count = User::count();
        $this->seed();
        $this->assertSame($count, User::count());
        $this->assertSame($password, $this->account('personal')->password);
        $this->assertSame('Pendaftaran', $admin->refresh()->roleLabel());
        $this->actingAs($admin)->get('/laporan')->assertOk();
        $this->get('/laporan?print=1')->assertForbidden();
        $role->givePermissionTo('reports.print');
        $this->get('/laporan?print=1')->assertOk();
    }

    public function test_delegated_admin_cannot_grant_more_access_than_their_own(): void
    {
        $this->actingAs($this->account('superadmin'));
        $this->postJson('/roles', ['name' => 'Terbatas', 'active' => 1])->assertOk();
        $limited = Role::whereName('Terbatas')->firstOrFail();
        $target = $this->createStaff('lia', [$limited->id]);
        $this->role('admin')->givePermissionTo(['users.view', 'users.update', 'users.assign-role', 'roles.view', 'roles.assign-permission']);
        $this->actingAs($this->account('admin'));
        $this->postJson("/roles/$limited->id/permissions", ['revision' => 'none', 'permissions' => ['roles.delete']])->assertForbidden();
        $this->postJson("/users/$target->id", ['roles' => [$this->role('superadmin')->id], 'name' => 'Lia', 'username' => 'lia', 'email' => 'lia@staff.test'])->assertForbidden();
        $this->assertSame([$limited->id], $target->refresh()->roles->modelKeys());
        $this->assertTrue($limited->refresh()->permissions->isEmpty());
    }
}
