<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveAccount;
use App\Models\User;
use App\Support\Access;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class AccessController extends Controller
{
    private function allowed(Role $role): bool
    {
        $actor = auth()->user();

        return $actor->isRoot() || ($role->legacy_key !== 'superadmin' && $role->permissions->pluck('name')->diff($actor->abilities())->isEmpty());
    }

    private function protect(User $user): void
    {
        abort_if($user->is(auth()->user()), 403, 'Gunakan menu kata sandi pribadi.');
        foreach ($user->roles as $role) {
            abort_unless($this->allowed($role), 403);
        }
    }

    private function write(callable $callback)
    {
        $result = DB::transaction(function () use ($callback) {
            // Serialize permission changes and recheck the actor after acquiring the lock.
            Role::where('legacy_key', 'superadmin')->lockForUpdate()->firstOrFail();
            $actor = auth()->user();
            $before = $actor->abilities()->sort()->values()->all();
            $actor->refresh()->unsetRelation('roles');
            abort_unless($actor->active && $actor->session_version === request()->session()->get('version.'.$actor->id, 0) && ! $actor->must_change_password && $before === $actor->abilities()->sort()->values()->all(), 403);
            $response = $callback();
            if (! User::where('active', true)->whereHas('roles', fn ($q) => $q->where('legacy_key', 'superadmin')->where('active', true))->exists()) {
                throw ValidationException::withMessages(['active' => 'Minimal satu Super Admin aktif harus dipertahankan.']);
            }

            return $response;
        });
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return response()->json($result);
    }

    public function users(Request $r)
    {
        $roles = Role::with('permissions')->orderBy('name')->get();
        $assignable = $roles->filter(fn ($role) => $this->allowed($role));
        $search = trim((string) $r->string('q'));
        $users = User::with('roles.permissions')
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q->where('name', 'like', "%$search%")->orWhere('username', 'like', "%$search%")->orWhere('email', 'like', "%$search%")))
            ->when($r->filled('role'), fn ($q) => $q->whereHas('roles', fn ($q) => $q->where('roles.id', $r->integer('role'))))
            ->when($r->filled('active'), fn ($q) => $q->where('active', $r->boolean('active')))
            ->orderByDesc('id')->paginate(12)->withQueryString();
        $manageable = fn ($account) => ! $account->is($r->user()) && $account->roles->every(fn ($role) => $this->allowed($role));

        return view('access.users', compact('users', 'roles', 'assignable', 'manageable'));
    }

    public function options(Request $r)
    {
        $search = (string) $r->string('q');

        return Role::where('name', 'like', "%$search%")->orderBy('name')->limit(40)->get(['id as value', 'name as text']);
    }

    public function saveUser(SaveAccount $r, ?User $user = null)
    {
        return $this->write(function () use ($r, $user) {
            $creating = ! $user;
            $target = $creating ? new User : $user->refresh();
            if (! $creating) {
                $this->protect($target);
            }
            $before = $creating ? [] : $target->roles->pluck('id')->all();
            $active = $r->user()->can('users.deactivate') && $r->has('active') ? $r->boolean('active') : ($creating ? true : $target->active);
            if (! $creating && $target->active !== $active) {
                $target->session_version++;
            }
            $target->forceFill($r->only('name', 'email', 'username', 'phone') + ['active' => $active]);
            if ($creating) {
                $target->forceFill(['password' => Hash::make($r->password), 'must_change_password' => true]);
            }
            $changed = array_intersect(array_keys($target->getDirty()), ['username', 'email', 'name', 'phone', 'active']);
            $target->save();
            if ($r->user()->can('users.assign-role') && $r->has('roles')) {
                $roles = Role::whereIn('id', $r->input('roles'))->get();
                abort_unless($roles->count() === count($r->input('roles')), 422);
                foreach ($roles as $role) {
                    abort_unless(($role->active || in_array($role->id, $before, true)) && $this->allowed($role), 403);
                }
                $target->syncRoles($roles);
            }
            $after = $target->roles()->pluck('roles.id')->all();
            Audit::record('users', $creating ? 'Tambah pengguna' : 'Edit pengguna', $target->id, ['fields' => array_values($changed), 'roles_before' => $before, 'roles_after' => $after, 'active' => $active]);

            return ['message' => 'Akun tersimpan.'];
        });
    }

    public function reset(Request $r, User $user)
    {
        $r->validate(['password' => 'required|string|min:12|max:72|confirmed'], ['password.confirmed' => 'Konfirmasi kata sandi berbeda.']);

        return $this->write(function () use ($user, $r) {
            $this->protect($user->refresh());
            $user->forceFill(['password' => Hash::make($r->password), 'must_change_password' => true, 'session_version' => $user->session_version + 1])->save();
            Audit::record('users', 'Reset kata sandi', $user->id);

            return ['message' => 'Kata sandi sementara tersimpan.'];
        });
    }

    public function toggle(Request $r, User $user)
    {
        $r->validate(['active' => 'required|boolean']);

        return $this->write(function () use ($user, $r) {
            $this->protect($user->refresh());
            $user->active = $r->boolean('active');
            $user->session_version++;
            $user->save();
            Audit::record('users', $user->active ? 'Aktifkan akun' : 'Nonaktifkan akun', $user->id);

            return ['message' => 'Status akun diperbarui.'];
        });
    }

    public function roles(Request $r)
    {
        $roles = Role::with('permissions')->withCount('users')->orderBy('id')->get();
        $selected = $roles->firstWhere('id', $r->integer('id')) ?? $roles->first();
        $editable = fn ($role) => $role->legacy_key !== 'superadmin' && $this->allowed($role) && ! $r->user()->roles->contains('id', $role->id);

        return view('access.roles', compact('roles', 'selected', 'editable'));
    }

    private function editable(Role $role): void
    {
        abort_if($role->legacy_key === 'superadmin' || auth()->user()->roles->contains('id', $role->id) || ! $this->allowed($role), 403, 'Role dilindungi atau sedang digunakan akun Anda.');
    }

    public function saveRole(Request $r, ?Role $role = null)
    {
        $fields = $r->validate(['name' => ['required', 'string', 'max:80', Rule::unique('roles')->ignore($role?->id)], 'description' => 'nullable|string|max:350', 'active' => 'required|boolean', 'copy' => 'nullable|integer|exists:roles,id'], ['name.unique' => 'Nama role telah digunakan.']);

        return $this->write(function () use ($role, $fields, $r) {
            $creating = ! $role;
            $target = $role ? $role->refresh() : new Role(['guard_name' => 'web']);
            if ($role) {
                $this->editable($target);
            }
            $previous = $target->only('name', 'active');
            $target->forceFill($r->only('name', 'description', 'active'))->save();
            if ($r->filled('copy')) {
                abort_unless($creating && $r->user()->can('roles.assign-permission'), 403);
                $source = Role::findOrFail($fields['copy']);
                abort_unless($this->allowed($source), 403);
                $target->syncPermissions($source->permissions);
            }
            Audit::record('roles', $creating ? 'Tambah role' : 'Edit role', $target->id, ['before' => $previous, 'after' => $target->only('name', 'active'), 'copy' => $fields['copy'] ?? null]);

            return ['message' => 'Role tersimpan.', 'url' => '/roles?id='.$target->id];
        });
    }

    public function permissions(Request $r, Role $role)
    {
        $names = collect(array_keys(Access::MODULES))->flatMap(fn ($m) => Access::permissions($m))->all();
        $r->validate(['permissions' => 'sometimes|array', 'permissions.*' => ['string', 'distinct', Rule::in($names)], 'revision' => 'required|string']);

        return $this->write(function () use ($role, $r) {
            $this->editable($role->refresh());
            $previous = $role->permissions->pluck('name')->sort()->values();
            if ($previous->implode('|') !== $r->revision && ! ($r->revision === 'none' && $previous->isEmpty())) {
                throw ValidationException::withMessages(['revision' => 'Izin sudah berubah. Muat ulang sebelum menyimpan.']);
            }
            $next = collect($r->input('permissions', []));
            abort_unless($next->diff($r->user()->abilities())->isEmpty(), 403);
            $role->syncPermissions($next->all());
            Audit::record('roles', 'Ubah izin role', $role->id, ['added' => $next->diff($previous)->values(), 'removed' => $previous->diff($next)->values()]);

            return ['message' => 'Perubahan izin langsung berlaku.'];
        });
    }

    public function remove(Role $role)
    {
        return $this->write(function () use ($role) {
            $this->editable($role->refresh());
            if ($role->users()->exists()) {
                throw ValidationException::withMessages(['role' => 'Pindahkan pengguna terlebih dahulu.']);
            }
            Audit::record('roles', 'Hapus role', $role->id, ['name' => $role->name]);
            $role->delete();

            return ['message' => 'Role dihapus.', 'url' => '/roles'];
        });
    }

    public function events(Request $r)
    {
        $term = trim((string) $r->string('q'));
        $entries = DB::table('events as e')->join('users as u', 'u.id', 'e.user_id')->select('e.*', 'u.name')
            ->when($term !== '', fn ($q) => $q->where(fn ($q) => $q->where('e.action', 'like', "%$term%")->orWhere('e.actor','like',"%$term%")->orWhere('e.module','like',"%$term%")->orWhere('u.name','like',"%$term%")))
            ->latest('e.id')->paginate(25)->withQueryString();

        return view('access.events',compact('entries'));
    }
}
