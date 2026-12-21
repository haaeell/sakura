<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\SamplePlan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SampleWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $_ENV['DEMO_PASSWORD'] = 'testing-only-1234';
        $this->seed();
        $this->actingAs(User::whereRole('admin')->firstOrFail());
    }

    private function testId(string $name): int
    {
        return DB::table('catalog')->where(['kind' => 'test', 'name' => $name])->value('id');
    }

    public function test_each_specimen_has_its_own_barcode_and_scan_opens_sample(): void
    {
        $this->post('/daftar', [
            'name' => 'Pasien Sampel', 'birth' => '1990-01-01', 'sex' => 'P', 'type' => 'Umum',
            'items' => [$this->testId('Hemoglobin'), $this->testId('Pemeriksaan Makroskopis / Warna'), $this->testId('Rontgen Thorax')],
        ])->assertRedirect('/kunjungan/1');

        $this->assertDatabaseCount('samples', 2);
        $this->assertDatabaseHas('tasks', ['visit_id' => 1, 'unit' => 'lab']);
        $this->assertDatabaseHas('tasks', ['visit_id' => 1, 'unit' => 'radiologi']);
        $samples = DB::table('samples')->where('visit_id', 1)->orderBy('id')->get();
        $codes = $samples->map(fn ($sample) => SamplePlan::code($sample->id));
        $this->assertNotSame($codes[0], $codes[1]);
        $this->get('/kunjungan/1/barcode-lab')->assertOk()->assertSee($codes[0])->assertSee($codes[1]);

        $urine = $samples->firstWhere('specimen', 'Urine');
        $this->get('/scan-lab/cari?code='.SamplePlan::code($urine->id))->assertRedirect('/sampel/'.$urine->id);
        $this->get('/sampel/'.$urine->id)->assertOk()->assertSee('Pasien Sampel')->assertSee('Pemeriksaan Makroskopis / Warna')->assertDontSee('Hemoglobin');
        $this->get('/scan-lab/cari?code='.urlencode('KSI251200001'))->assertSessionHasErrors('code');
    }

    public function test_radiology_only_order_does_not_create_lab_sample(): void
    {
        $this->post('/daftar', [
            'name' => 'Pasien Rontgen', 'birth' => '1990-01-01', 'sex' => 'L', 'type' => 'Umum',
            'items' => [$this->testId('Rontgen Thorax')],
        ])->assertRedirect('/kunjungan/1');

        $this->assertDatabaseCount('samples', 0);
        $this->assertDatabaseCount('tasks', 1);
        $this->assertDatabaseHas('tasks', ['visit_id' => 1, 'unit' => 'radiologi']);
        $this->get('/kunjungan/1/barcode-lab')->assertNotFound();
    }

    public function test_package_creates_samples_from_its_examinations(): void
    {
        $this->post('/daftar', [
            'name' => 'Pasien Paket', 'birth' => '1990-01-01', 'sex' => 'P', 'type' => 'MCU',
            'inst' => DB::table('catalog')->where('kind', 'inst')->value('id'),
            'doctor' => DB::table('catalog')->where('kind', 'doctor')->value('id'),
            'package' => DB::table('catalog')->where('kind', 'package')->value('id'),
        ])->assertRedirect('/kunjungan/1');

        $this->assertSame(['Darah EDTA', 'Serum'], DB::table('samples')->where('visit_id', 1)->orderBy('specimen')->pluck('specimen')->all());
        $this->assertDatabaseHas('tasks', ['visit_id' => 1, 'unit' => 'radiologi']);
    }

    public function test_another_container_of_the_same_type_gets_a_new_sample_id(): void
    {
        $this->post('/daftar', [
            'name' => 'Pasien Dua Tabung', 'birth' => '1990-01-01', 'sex' => 'P',
            'type' => 'Umum', 'items' => [$this->testId('Hemoglobin')],
        ])->assertRedirect('/kunjungan/1');
        $first = DB::table('samples')->first();
        $this->post('/sampel/'.$first->id.'/wadah')->assertForbidden();

        $this->actingAs(User::whereRole('lab')->firstOrFail());
        $this->post('/sampel/'.$first->id.'/wadah')->assertRedirect('/sampel/2');
        $second = DB::table('samples')->find(2);
        $this->assertSame($first->specimen, $second->specimen);
        $this->assertSame(2, $second->sequence);
        $this->assertNotSame(SamplePlan::code($first->id), SamplePlan::code($second->id));
        $this->get('/kunjungan/1/barcode-lab')->assertSee(SamplePlan::code($first->id))->assertSee(SamplePlan::code($second->id));
        $this->get('/kunjungan/1/barcode-lab?sample='.$second->id)->assertDontSee(SamplePlan::code($first->id))->assertSee(SamplePlan::code($second->id));
    }

    public function test_reactivity_result_is_selected_and_validated(): void
    {
        $id = $this->testId('HIV');
        $this->post('/daftar', [
            'name' => 'Pasien Reaktivitas', 'birth' => '1990-01-01', 'sex' => 'P', 'type' => 'Umum', 'items' => [$id],
        ])->assertRedirect('/kunjungan/1');
        $this->actingAs(User::whereRole('lab')->firstOrFail());
        $this->get('/kunjungan/1')->assertSee('value="Reaktif"', false)->assertSee('value="Non-reaktif"', false);
        $taskId = DB::table('tasks')->where('visit_id', 1)->value('id');
        $this->post('/tugas/'.$taskId, ['version' => 0, 'status' => 'Selesai', 'd' => ['p'.$id => 'Hasil lain']])->assertSessionHasErrors('d.p'.$id);
        $this->post('/tugas/'.$taskId, ['version' => 0, 'status' => 'Selesai', 'd' => ['p'.$id => 'Non-reaktif']])->assertSessionHasNoErrors();
    }

    public function test_text_radiology_exam_stays_in_radiology_without_photo_requirement(): void
    {
        $this->post('/master', [
            'kind' => 'test', 'name' => 'Interpretasi Radiologi', 'price' => 0,
            'category' => 'Radiologi', 'mode' => 'teks', 'department' => 'radiologi',
            'result_options' => "Normal\nAbnormal",
        ])->assertSessionHasNoErrors();
        $id = $this->testId('Interpretasi Radiologi');
        $this->post('/daftar', [
            'name' => 'Pasien Radiologi Teks', 'birth' => '1990-01-01', 'sex' => 'P',
            'type' => 'Umum', 'items' => [$id],
        ])->assertRedirect('/kunjungan/1');

        $this->assertDatabaseCount('samples', 0);
        $this->assertDatabaseCount('tasks', 1);
        $this->assertDatabaseHas('tasks', ['visit_id' => 1, 'unit' => 'radiologi']);
        $this->actingAs(User::whereRole('radiologi')->firstOrFail());
        $this->get('/kunjungan/1')->assertSee('Interpretasi Radiologi')->assertSee('value="Normal"', false)->assertDontSee('name="photo"', false);
        $taskId = DB::table('tasks')->where('visit_id', 1)->value('id');
        $this->post('/tugas/'.$taskId, ['version' => 0, 'status' => 'Selesai', 'd' => ['p'.$id => 'Normal']])->assertSessionHasNoErrors();
    }
}
