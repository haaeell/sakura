<?php

namespace App\Support;

final class ResultOptions
{
    public static function forTest(array $test): array
    {
        if (($test['mode'] ?? '') !== 'teks') {
            return [];
        }
        if (! empty($test['result_options'])) {
            return $test['result_options'];
        }

        $name = $test['name'] ?? '';
        if (in_array($name, ['HBsAg', 'TPHA', 'HCV', 'HIV', 'Syphillis', 'Rapid Antigen'], true)) {
            return ['Reaktif', 'Non-reaktif'];
        }
        if ($name === 'PCR') {
            return ['Terdeteksi', 'Tidak terdeteksi'];
        }
        if (($test['category'] ?? '') === 'Toksikologi (Urine)' || $name === 'Tes Kehamilan / Tes Kehamilan') {
            return ['Positif', 'Negatif'];
        }
        if ($name === 'Golongan Darah + Rhesus') {
            return ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];
        }
        if ($name === 'Pemeriksaan Makroskopis / Kekeruhan') {
            return ['Jernih', 'Keruh'];
        }

        return [];
    }
}
