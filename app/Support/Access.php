<?php

namespace App\Support;

use App\Models\User;

final class Access
{
    public const UNITS = ['perawat' => 'nursing', 'lab' => 'laboratory', 'radiologi' => 'radiology', 'farmasi' => 'pharmacy'];

    public const MASTERS = ['test' => 'examinations', 'inst' => 'institutions', 'doctor' => 'doctors', 'rad' => 'doctors', 'package' => 'packages'];

    public const MODULES = [
        'dashboard' => ['Dashboard', 'view statistics'],
        'patients' => ['Pasien', 'view create history'],
        'registrations' => ['Pendaftaran', 'view create print'],
        'nursing' => ['Perawat', 'view create update complete revise'],
        'laboratory' => ['Laboratorium', 'view create update complete revise print'],
        'radiology' => ['Radiologi', 'view create update upload complete revise print'],
        'doctor' => ['Dokter', 'view monitoring history print'],
        'pharmacy' => ['Farmasi', 'view create update complete revise'],
        'institutions' => ['Instansi', 'view create update'],
        'doctors' => ['Dokter & radiologis', 'view create update'],
        'examinations' => ['Pemeriksaan', 'view create update verify'],
        'packages' => ['Paket pemeriksaan', 'view create update'],
        'reports' => ['Laporan', 'view print export'],
        'users' => ['Pengguna', 'view create update deactivate reset-password assign-role'],
        'roles' => ['Role & Permission', 'view create update delete assign-permission'],
        'activity-logs' => ['Log Aktivitas', 'view'],
    ];

    public const ACTIONS = ['view' => 'Lihat', 'create' => 'Tambah', 'update' => 'Edit', 'delete' => 'Hapus', 'print' => 'Cetak', 'statistics' => 'Statistik', 'history' => 'Riwayat', 'complete' => 'Selesaikan', 'revise' => 'Revisi', 'upload' => 'Unggah foto', 'monitoring' => 'Monitoring', 'verify' => 'Verifikasi rujukan', 'export' => 'Ekspor', 'deactivate' => 'Aktivasi', 'reset-password' => 'Reset sandi', 'assign-role' => 'Atur role', 'assign-permission' => 'Atur izin'];

    public static function permissions(string $module): array
    {
        return array_map(fn ($action) => "$module.$action", explode(' ', self::MODULES[$module][1]));
    }

    public static function landing(User $u): string
    {
        if ($u->must_change_password) {
            return '/password';
        }
        foreach (['dashboard.view' => '/', 'patients.view' => '/?view=patients', 'registrations.view' => '/daftar', 'reports.view' => '/laporan', 'users.view' => '/users', 'roles.view' => '/roles', 'activity-logs.view' => '/activity'] as $ability => $path) {
            if ($u->can($ability) && ($ability !== 'registrations.view' || $u->can('patients.view'))) {
                return $path;
            }
        }
        foreach (self::MASTERS as $key => $module) {
            if ($u->can("$module.view")) {
                return '/master?kind='.$key;
            }
        }

        return '/password';
    }

    public static function units(User $u): array
    {
        return array_keys(array_filter(self::UNITS, fn ($module) => $u->can("$module.view")));
    }

    public static function writable($t): bool
    {
        $module = self::UNITS[$t->unit];

        return auth()->user()->can($module.($t->status === 'Belum' ? '.create' : '.update'));
    }
}
