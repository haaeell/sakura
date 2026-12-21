<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

final class SamplePlan
{
    public const SPECIMENS = [
        'Darah EDTA' => 'Darah EDTA',
        'Serum' => 'Serum',
        'Darah sitrat' => 'Darah sitrat',
        'Urine' => 'Urine',
        'Feses' => 'Feses',
        'Swab' => 'Swab',
        'Dahak' => 'Dahak',
        'Lainnya' => 'Lainnya',
    ];

    public static function department(array $test): string
    {
        return $test['department'] ?? (($test['category'] ?? '') === 'Radiologi' || ($test['mode'] ?? '') === 'foto' ? 'radiologi' : 'lab');
    }

    public static function specimen(array $test): string
    {
        if (! empty($test['specimen'])) {
            return $test['specimen'];
        }

        return match ($test['category'] ?? '') {
            'Hematologi' => in_array($test['name'] ?? '', ['Waktu Pembekuan', 'Waktu Perdarahan'], true) ? 'Darah sitrat' : 'Darah EDTA',
            'Kimia Klinik', 'Imunologi dan Serologi' => 'Serum',
            'Urinalisis', 'Toksikologi (Urine)' => 'Urine',
            'Pemeriksaan Feses' => 'Feses',
            'Pemeriksaan Antigen dan Molekuler' => 'Swab',
            'Mikrobiologi' => 'Dahak',
            default => 'Lainnya',
        };
    }

    public static function grouped(array $order): array
    {
        $groups = [];
        foreach ($order['tests'] ?? [] as $id => $test) {
            if (self::department($test) !== 'lab') {
                continue;
            }
            $groups[self::specimen($test)][] = (int) $id;
        }

        return $groups;
    }

    public static function createForVisit(int $visitId, array $order): void
    {
        foreach (self::grouped($order) as $specimen => $ids) {
            DB::table('samples')->insertOrIgnore([
                'visit_id' => $visitId,
                'specimen' => $specimen,
                'sequence' => 1,
                'tests' => json_encode($ids),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public static function code(int $sampleId): string
    {
        return 'SMP'.sprintf('%08d', $sampleId);
    }
}
