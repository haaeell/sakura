<?php

namespace App\Support;

use Illuminate\Validation\ValidationException;

final class LabReference
{
    public const LABELS = ['L' => 'Rendah', 'N' => 'Normal', 'H' => 'Tinggi'];

    public static function validate(array $test): void
    {
        $ref = $test['ref'] ?? [];
        if ($test['mode'] === 'teks') {
            if (! in_array(count($ref), [2, 4], true) || ! array_filter($ref, fn ($v) => filled($v))) {
                throw ValidationException::withMessages(['ref' => 'Isi rujukan teks sebelum verifikasi.']);
            }

            return;
        }
        if ($test['mode'] !== 'angka' || count($ref) !== 4 || ! array_is_list($ref)) {
            throw ValidationException::withMessages(['ref' => 'Periksa format rujukan angka.']);
        }
        foreach (['Laki-laki', 'Perempuan'] as $index => $label) {
            [$min,$max] = array_slice($ref, $index * 2, 2);
            if (blank($min) && blank($max)) {
                throw ValidationException::withMessages(['ref' => "$label perlu setidaknya satu batas rujukan."]);
            }
            foreach ([$min, $max] as $value) {
                if (filled($value) && ! preg_match('/^-?\d+(?:\.\d+)?$/D', (string) $value)) {
                    throw ValidationException::withMessages(['ref' => "$label harus menggunakan angka desimal."]);
                }
            }
            if (filled($min) && filled($max) && $min > $max) {
                throw ValidationException::withMessages(['ref' => "Batas minimum $label melebihi maksimum."]);
            }
        }
    }

    public static function describe(array $test, string $sex): ?array
    {
        if (! in_array($sex, ['L', 'P'], true)) {
            return null;
        }
        $refs = $test['ref'] ?? [];
        $index = $sex === 'L' ? 0 : 1;
        if (count($refs) === 2 && $test['mode'] === 'teks') {
            return filled($refs[$index]) ? ['label' => $refs[$index]] : null;
        }
        if (count($refs) !== 4) {
            return null;
        }
        [$min,$max] = array_slice($refs, 2 * $index, 2);
        $min = filled($min) ? $min : null;
        $max = filled($max) ? $max : null;
        if ($min === null && $max === null) {
            return null;
        }
        if ($test['mode'] === 'teks') {
            return ['label' => implode(' – ', array_filter([$min, $max], fn ($v) => filled($v)))];
        }
        $label = $min === null ? "≤ $max" : ($max === null ? "≥ $min" : "$min – $max");

        return compact('min', 'max', 'label');
    }

    public static function flag(array $range, mixed $result): ?string
    {
        if (! array_key_exists('min', $range) || ! is_numeric($result) || ! is_finite((float) $result)) {
            return null;
        }
        if ($range['min'] !== null && $result < $range['min']) {
            return 'L';
        }
        if ($range['max'] !== null && $result > $range['max']) {
            return 'H';
        }

        return 'N';
    }

    public static function findings(array $tests, array $results, string $sex): array
    {
        $findings = [];
        foreach ($tests as $id => $test) {
            if (($test['mode'] ?? '') !== 'angka' || ! ($test['verified'] ?? false)) {
                continue;
            }
            $range = self::describe($test, $sex);
            if (! $range) {
                continue;
            }
            $value = $results['p'.$id] ?? null;
            $flag = self::flag($range, $value);
            if (! in_array($flag, ['L', 'H'], true)) {
                continue;
            }
            $findings[] = [
                'name' => $test['name'] ?? (string) $id,
                'value' => $value,
                'unit' => $test['unit'] ?? '',
                'ref' => $range['label'] ?? '',
                'flag' => $flag,
                'label' => self::LABELS[$flag],
            ];
        }

        return $findings;
    }
}
