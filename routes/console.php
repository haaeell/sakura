<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use App\Models\User;
use Database\Seeders\AccessSeeder;
use Spatie\Permission\Models\Role;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('sakura:init-admin', function () {
    if (User::exists()) {
        $this->error('Inisialisasi hanya dapat dilakukan saat tabel pengguna masih kosong.');

        return 1;
    }

    $input = [
        'name' => $this->ask('Nama Super Admin'),
        'username' => $this->ask('Username Super Admin'),
        'email' => $this->ask('Email Super Admin'),
        'password' => $this->secret('Kata sandi (minimal 12 karakter)'),
        'password_confirmation' => $this->secret('Ulangi kata sandi'),
    ];
    $validation = Validator::make($input, [
        'name' => 'required|string|max:100',
        'username' => ['required', 'string', 'max:100', 'regex:/^[a-zA-Z0-9._-]+$/'],
        'email' => 'required|email|max:190',
        'password' => 'required|string|min:12|max:72|confirmed',
    ]);
    if ($validation->fails()) {
        foreach ($validation->errors()->all() as $error) {
            $this->error($error);
        }

        return 1;
    }

    $this->call('db:seed', ['--class' => AccessSeeder::class, '--force' => true]);
    DB::transaction(function () use ($input) {
        $role = Role::where('legacy_key', 'superadmin')->firstOrFail();
        $user = new User;
        $user->forceFill([
            'name' => $input['name'],
            'username' => $input['username'],
            'email' => $input['email'],
            'password' => Hash::make($input['password']),
            'active' => true,
            'must_change_password' => false,
        ])->save();
        $user->assignRole($role);
    });

    $this->info('Super Admin berhasil dibuat.');

    return 0;
})->purpose('Create the first Super Admin without demo accounts');
