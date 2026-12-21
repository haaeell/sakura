<?php

namespace Database\Seeders;

use App\Http\Controllers\Clinic;
use App\Models\User;
use App\Support\Access;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class AccessSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        DB::transaction(function () {
            $all = collect(array_keys(Access::MODULES))->flatMap(fn ($m) => Access::permissions($m));
            foreach ($all as $p) {
                Permission::findOrCreate($p, 'web');
            }
            $common = ['dashboard.view', 'dashboard.statistics', 'patients.view'];
            $views = array_map(fn ($m) => "$m.view", array_values(Access::UNITS));
            $masters = collect(Access::MASTERS)->unique()->flatMap(fn ($m) => Access::permissions($m))->reject(fn ($p) => $p === 'examinations.verify')->all();
            $defaults = Role::where('legacy_key', 'superadmin')->exists() ? [] : Clinic::ROLES;
            foreach ($defaults as $key => $name) {
                $role = Role::firstOrCreate(['legacy_key' => $key], ['name' => $name, 'guard_name' => 'web']);
                if (! $role->wasRecentlyCreated) {
                    continue;
                }
                $permissions = match ($key) {
                    'superadmin' => $all->all(),
                    'admin' => [...$common, ...$views, ...$masters, 'patients.create', 'patients.history', 'doctor.view', 'doctor.monitoring', ...Access::permissions('registrations'), ...Access::permissions('reports')],
                    'dokter' => [...$common, ...$views, ...Access::permissions('doctor')],
                    default => [...$common, ...Access::permissions(Access::UNITS[$key])],
                };
                $role->syncPermissions($permissions);
            }
            foreach (User::whereNull('username')->orderBy('id')->get() as $user) {
                $base = Str::slug(Str::before($user->email, '@')) ?: 'user';
                $username = $base;
                while (User::where('username', $username)->exists()) {
                    $username .= '-'.$user->id;
                }
                $role = Role::where('legacy_key', $user->role)->first();
                if ($role) {
                    $user->assignRole($role);
                }
                DB::table('users')->where('id', $user->id)->update(['username' => $username, 'active' => (bool) $role]);
            }
        });
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
