<?php

namespace Database\Seeders;

use App\Http\Controllers\Clinic;
use App\Support\SamplePlan;
use App\Support\ResultOptions;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class DemoSeeder extends Seeder
{
    private const MARKER = 'sakura-demo-v1';

    public function run(): void
    {
        if (! app()->environment('local', 'testing', 'staging')) {
            throw new \RuntimeException('Data demo hanya boleh dipasang di lingkungan lokal, pengujian, atau staging.');
        }
        if (DB::table('patients')->where('profile->demo', self::MARKER)->exists()) {
            $this->command?->info('Data demo Sakura sudah tersedia.');

            return;
        }
        $users = DB::table('users')->where('email', 'like', '%@sakura.test')->pluck('id', 'role');
        if (array_diff(array_keys(Clinic::ROLES), $users->keys()->all())) {
            throw new \RuntimeException('Jalankan DatabaseSeeder terlebih dahulu.');
        }
        $clinic = app(Clinic::class);
        $catalog = $clinic->catalog();
        $package = $catalog->where('kind', 'package')->firstWhere('name', 'MCU Dasar (Demo)');
        $general = $catalog->where('kind', 'test')->whereIn('name', ['Hemoglobin', 'Hematokrit', 'Leukosit', 'Trombosit', 'Eritrosit'])->keys()->all();
        if (! $package || count($general) !== 5 || $catalog->only($package->data['items'])->count() !== count($package->data['items'])) {
            throw new \RuntimeException('Katalog pemeriksaan demo tidak lengkap.');
        }
        $photo = 'rontgen/sakura-demo-v1.png';
        if (! Storage::disk('local')->exists($photo) && ! Storage::disk('local')->put($photo, file_get_contents(__DIR__.'/radiologi-demo.png'))) {
            throw new \RuntimeException('Gagal menyimpan contoh lampiran radiologi.');
        }
        DB::transaction(function () use ($users, $clinic, $catalog, $package, $general, $photo) {
            $institutions = ['LPK Sakura Demo', 'PT Bahari (Demo)', 'CV Mekar Jaya (Demo)', 'LPK Nusantara (Demo)'];
            foreach (array_slice($institutions, 1) as $name) {
                DB::table('catalog')->insertOrIgnore(['kind' => 'inst', 'name' => $name, 'data' => '{}']);
            }
            $names = ['Ayu', 'Rizky', 'Dewi', 'Fajar', 'Siti', 'Bayu', 'Nadia', 'Dimas', 'Ratna', 'Bima', 'Laras', 'Raka', 'Citra', 'Arif', 'Rina', 'Bagas'];
            $last = ['Pratama', 'Wijaya', 'Saputra', 'Nugraha', 'Kusuma', 'Ramadhan', 'Permana', 'Utama'];
            $people = [];
            foreach ($last as $surname) {
                foreach ($names as $i => $first) {
                    $people[] = DB::table('patients')->insertGetId([
                        'name' => "$first $surname", 'birth' => today()->subYears(20 + count($people) % 32)->subDays(count($people) * 17 % 350)->toDateString(),
                        'sex' => $i % 2 ? 'L' : 'P', 'profile' => json_encode(['demo' => self::MARKER, 'address' => 'Indramayu (Demo)', 'job' => 'Karyawan (Demo)']),
                    ]);
                }
            }
            $number = 0;
            $today = today();
            $now = now();
            foreach (range(330, 0) as $ago) {
                if ($ago >= 30 && $ago % 10 !== 0) {
                    continue;
                }
                $count = $ago === 0 ? 22 : ($ago < 30 ? 8 + ($ago * 7) % 13 : 3 + $ago % 7);
                for ($i = 0; $i < $count; $i++) {
                    $at = $today->copy()->subDays($ago)->setTime(7, 0)->addMinutes($i * 39);
                    if ($ago === 0 && $at->gt($now)) {
                        $at = $now->copy();
                    }
                    $mcu = (($i * 3 + $ago) % 10) < (3 + $ago % 5);
                    $nurse = $mcu || $i % 3 !== 0;
                    $pharmacy = $i % 3 !== 1;
                    $order = ['inst' => $mcu ? $institutions[($number + $ago) % 4] : '', 'doctor' => $mcu ? 'dr. Nara (Demo)' : '',
                        'package' => $mcu ? $package->name : '', 'price' => $mcu ? $package->data['price'] : 0, 'tests' => []];
                    $ids = $mcu ? $package->data['items'] : array_slice($general, 0, 2 + $i % 4);
                    $units = [];
                    foreach ($ids as $id) {
                        $test = $catalog[$id];
                        $order['tests'][$id] = ['name' => $test->name] + $test->data;
                        $units[] = SamplePlan::department(['name' => $test->name] + $test->data);
                        if (! $mcu) {
                            $order['price'] += $test->data['price'];
                        }
                    }
                    if ($nurse) {
                        $units[] = 'perawat';
                    }
                    if ($pharmacy) {
                        $units[] = 'farmasi';
                    }
                    $visit = DB::table('visits')->insertGetId(['patient_id' => $people[$number++ % count($people)], 'type' => $mcu ? 'MCU' : 'Umum',
                        'order_data' => json_encode($order), 'created_at' => $at, 'updated_at' => $at]);
                    SamplePlan::createForVisit($visit, $order);
                    DB::table('events')->insert(['user_id' => $users['admin'], 'action' => "Pendaftaran #$visit (Demo)", 'created_at' => $at]);
                    foreach (array_values(array_unique($units)) as $offset => $unit) {
                        $status = match (true) {
                            $ago === 0 && $unit === 'radiologi' && $i === 14 => 'Revisi',
                            $ago >= 7 || $i < $count * ($ago === 0 ? .35 : .72) => 'Selesai',
                            $i >= $count - 3 => 'Belum',
                            default => ['Selesai', 'Draft', 'Belum', 'Selesai', 'Revisi'][($i + $offset + $ago) % 5],
                        };
                        $task = DB::table('tasks')->insertGetId(['visit_id' => $visit, 'unit' => $unit, 'created_at' => $at, 'updated_at' => $at]);
                        if ($status === 'Belum') {
                            continue;
                        }
                        $data = $this->answers($unit, $order, $clinic, $at);
                        if ($status === 'Draft') {
                            $data = array_slice($data, 0, max(1, intdiv(count($data), 2)), true);
                        }
                        $version = 0;
                        foreach ($status === 'Revisi' ? ['Selesai', 'Revisi'] : [$status] as $state) {
                            $updated = min($now, $at->copy()->addMinutes(5 + $offset * 3 + $version));
                            $values = ['results' => json_encode($data), 'status' => $state, 'author' => $users[$unit],
                                'photo' => $unit === 'radiologi' ? $photo : null, 'version' => ++$version];
                            DB::table('task_versions')->insert($values + ['task_id' => $task, 'created_at' => $updated]);
                        }
                        DB::table('tasks')->where('id', $task)->update($values + ['updated_at' => $updated]);
                        DB::table('visits')->where('id', $visit)->update(['updated_at' => $updated]);
                    }
                }
            }
            $this->command?->info(count($people)." pasien fiktif dan $number kunjungan ditambahkan.");
        });
    }

    private function answers(string $unit, array $order, Clinic $clinic, $at): array
    {
        if ($unit === 'radiologi') {
            return ['rad' => 'dr. Dini (Demo)', 'note' => '**Simulasi** — Lampiran contoh untuk demonstrasi.'];
        }
        if ($unit === 'farmasi') {
            return ['drug' => 'Produk contoh (Demo)', 'qty' => 1, 'usage' => 'Simulasi pelayanan farmasi', 'note' => 'Data fiktif'];
        }
        $values = [];
        if ($unit === 'perawat') {
            foreach (range(0, 15) as $n) {
                $values['h'.$n] = 'Tidak';
            }

            return $values + ['f0' => 165, 'f1' => 60, 'f2' => 120, 'f3' => 80, 'f4' => 76, 'f5' => 36.5, 'f6' => 18, 'f7' => 98,
                'doctor' => 'dr. Nara (Demo)', 'time' => $at->format('Y-m-d\TH:i'), 'conclusion' => 'Contoh pengisian pemeriksaan (Demo)', 'imt' => 22.04];
        }
        foreach ($clinic->fields('lab', $order) as $fields) {
            foreach ($fields as $key => $field) {
                $test = $order['tests'][substr($key, 1)];
                $options = ResultOptions::forTest($test);
                $values[$key] = match ($order['tests'][substr($key, 1)]['name']) {
                    'Hemoglobin' => 13.8,'Hematokrit' => 42,'Trombosit' => 270,'Leukosit' => 7.1,'Eritrosit' => 4.7,
                    'Golongan Darah + Rhesus' => 'O+',
                    default => $field[1] === 'number' ? 1 : ($options ? end($options) : 'Negatif'),
                };
            }
        }

        return $values;
    }
}
