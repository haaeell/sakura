<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ReferenceSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing', 'staging')) {
            throw new \RuntimeException('Rujukan contoh hanya untuk instalasi demo lokal atau staging.');
        }
        $base = collect(json_decode(file_get_contents(__DIR__.'/tests.json'), true))->mapWithKeys(fn ($row) => [$row[0] => $row[1]]);
        $sources = [
            'kemenkes' => ['Kemenkes RI · Tabel 3, hlm. 17', 'https://www.kemkes.go.id/app_asset/file_content_download/1700096211655568d31f7cd8.56572518.pdf#page=17'],
            'diff' => ['MedlinePlus · Blood differential', 'https://medlineplus.gov/ency/article/003657.htm'],
            'plt' => ['PubMed · Sysmex XN-10', 'https://pubmed.ncbi.nlm.nih.gov/31079661/'],
            'chem' => ['MedlinePlus · Comprehensive metabolic panel', 'https://medlineplus.gov/ency/article/003468.htm'],
            'crp' => ['Mayo Clinic Laboratories · CRP', 'https://www.mayocliniclabs.com/test-catalog/overview/9731'],
            'bta' => ['CDC · Pemeriksaan BTA', 'https://www.cdc.gov/tb/hcp/testing-diagnosis/clinical-and-laboratory-diagnosis.html'],
            'feses' => ['Poltekkes Aceh · Pemeriksaan feses', 'https://tlm.poltekkesaceh.ac.id/wp-content/uploads/2025/01/G24-08-03-EBOOK-Pembuatan-dan-Pemeriksaan-pada-Analis-Kesehatan-REVISI.pdf#page=25'],
            'lipid' => ['MedlinePlus · Cholesterol levels', 'https://medlineplus.gov/cholesterollevelswhatyouneedtoknow.html'],
            'ada' => ['American Diabetes Association · Diagnosis', 'https://diabetes.org/about-diabetes/diagnosis'],
        ];
        $guide = 'https://puskesmaslabuapi-dikes.lombokbaratkab.go.id/media/Kepmenkes_nomor_HK.01.07_MENKES_1186_2022_-_PPK_Dokter_Mei_2022.pdf#page=';
        $sources['ivy'] = ['Kemenkes RI · PPK 2022, hlm. 1311', $guide.'1311'];
        $sources['lee'] = ['Kemenkes RI · PPK 2022, hlm. 1312', $guide.'1312'];
        // Two numbers apply to both sexes. Four are min/max for L then P.
        $drafts = [
            'Hemoglobin' => ['kemenkes', ['13.5', '18', '12', '15']],
            'Hematokrit' => ['kemenkes', ['40', '54', '35', '49']],
            'Eritrosit' => ['kemenkes', ['4.2', '6', '3.8', '5.2']],
            'MCV' => ['kemenkes', ['80', '100'], 'fL'],
            'MCH' => ['kemenkes', ['26', '34']],
            'MCHC' => ['kemenkes', ['32', '36']],
            'RDW' => ['kemenkes', ['11.5', '14.5']],
            'Leukosit' => ['kemenkes', ['3.6', '10.6']],
            'Trombosit' => ['kemenkes', ['150', '450']],
            'Limfosit' => ['diff', ['20', '40']],
            'Monosit' => ['diff', ['2', '8']],
            'Neutrofil' => ['diff', ['40', '60']],
            'Eosinofil' => ['diff', ['1', '4']],
            'Basofil' => ['diff', ['0.5', '1']],
            'MPV' => ['plt', ['9.1', '13.0', '9.2', '12.8'], 'fL', 'Populasi Inggris, alat Sysmex XN-10.'],
            'PDW' => ['plt', ['9.3', '17.3'], 'fL', 'Populasi Inggris, alat Sysmex XN-10.'],
            'PCT' => ['plt', ['0.16', '0.35', '0.18', '0.37'], '%', 'Plateletcrit pada Sysmex XN-10, bukan prokalsitonin.'],
            'Waktu Pembekuan' => ['lee', ['5', '15'], 'menit', 'Metode tabung modifikasi Lee–White.'],
            'Waktu Perdarahan' => ['ivy', ['2', '6'], 'menit', 'Khusus metode Ivy.'],
            'Ureum' => ['kemenkes', ['9', '26', '8', '26']],
            'Creatinin' => ['kemenkes', ['0.71', '1.16', '0.56', '0.96']],
            'SGPT' => ['kemenkes', ['18', '62', '14', '44'], 'U/L', 'ALT'],
            'SGOT' => ['kemenkes', ['18', '36', '15', '34'], 'U/L', 'AST'],
            'Protein Total' => ['chem', ['6.0', '8.3']],
            'CRP' => ['crp', '< 5.0', 'mg/L', 'CRP serum kuantitatif. Hanya teks karena batas bersifat eksklusif.'],
            'Preparat BTA' => ['bta', 'BTA tidak terlihat', null, 'Hasil apus negatif tidak menyingkirkan TB.'],
            'Pemeriksaan Makroskopis / Bau' => ['feses', 'Khas'],
            'Pemeriksaan Makroskopis / Konsistensi' => ['feses', 'Tidak terlalu lembek atau keras'],
            // Context-dependent thresholds cannot be encoded as inclusive min/max.
            'Glukosa 2 Jam PP' => ['kemenkes', null, null, 'Tanpa keluhan DM < 140 mg/dL, dengan keluhan DM < 200 mg/dL. Tentukan konteks sebelum mengisi batas.'],
            'Glukosa Sewaktu' => ['ada', null, null, 'Ambang diagnosis 200 mg/dL bergantung pada gejala. Tidak ada rentang otomatis di sini.'],
            'Kolesterol Total' => ['lipid', null, null, 'Target umum dewasa < 200 mg/dL. Bukan batas minimum.'],
            'LDL Kolesterol' => ['lipid', null, null, 'Target umum dewasa < 100 mg/dL. Sesuaikan dengan risiko pasien.'],
        ];
        $count = DB::transaction(function () use ($drafts, $base, $sources) {
            $count = 0;
            foreach ($drafts as $name => $row) {
                [$key,$values] = $row;
                $item = DB::table('catalog')->where(['kind' => 'test', 'name' => $name, 'active' => true])->lockForUpdate()->first();
                if (! $item) {
                    continue;
                }
                $data = json_decode($item->data, true);
                if (! empty($data['verified']) || isset($data['reference_source']) || array_diff_key($data, ['price' => true]) != array_diff_key($base[$name], ['price' => true])) {
                    continue;
                }
                if (is_string($values)) {
                    $data['ref'] = [$values, $values];
                    $data['mode'] = 'teks';
                } else {
                    $data['mode'] = 'angka';
                    $data['ref'] = $values === null ? [null, null, null, null] : (count($values) === 2 ? array_merge($values, $values) : $values);
                }
                $data['unit'] = $row[2] ?? $data['unit'];
                $data['reference_source'] = ['title' => $sources[$key][0], 'url' => $sources[$key][1], 'note' => $row[3] ?? ''];
                $data['verified'] = false;
                DB::table('catalog')->where('id', $item->id)->update(['data' => json_encode($data)]);
                $count++;
            }

            return $count;
        });
        $this->command?->info("$count rujukan contoh diperbarui.");
    }
}
