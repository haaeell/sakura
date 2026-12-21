<?php

namespace Database\Seeders;

use App\Http\Controllers\Clinic;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing', 'staging')) {
            throw new \RuntimeException('Seeder hanya untuk demo lokal atau staging.');
        }
        $staging = app()->environment('staging');
        $password = $staging ? config('staging.demo_password') : env('DEMO_PASSWORD', 'password');
        if ($staging && (! is_string($password) || strlen($password) < 12)) {
            throw new \RuntimeException('Isi DEMO_PASSWORD minimal 12 karakter untuk staging.');
        }
        if (! $staging && (! is_string($password) || ($password !== 'password' && strlen($password) < 12))) {
            throw new \RuntimeException('Gunakan kata sandi demo bawaan atau isi DEMO_PASSWORD minimal 12 karakter.');
        }
        foreach (Clinic::ROLES as $role => $name) {
            if (DB::table('users')->where('role', $role)->exists()) {
                continue;
            }
            DB::table('users')->insertOrIgnore(['name' => $name, 'role' => $role, 'email' => $role.'@sakura.test', 'password' => Hash::make($password)]);
        }
        $this->call(AccessSeeder::class);
        $add = function ($kind, $name, $data = []) {
            DB::table('catalog')->insertOrIgnore(compact('name', 'kind') + ['data' => json_encode($data)]);
        };
        foreach (json_decode(file_get_contents(__DIR__.'/tests.json'), true) as [$n,$d]) {
            $add('test', $n, $d);
        }
        $this->call(ReferenceSeeder::class);
        $add('inst', 'LPK Sakura Demo');
        $add('doctor', 'dr. Nara (Demo)');
        $add('rad', 'dr. Dini (Demo)');
        $add('package', 'MCU Dasar (Demo)', ['items' => DB::table('catalog')->whereIn('name', ['Hemoglobin', 'HIV', 'HCV', 'Syphillis', 'Golongan Darah + Rhesus', 'Rontgen Thorax'])->pluck('id'), 'price' => 450000, 'nurse' => true]);
    }
}
