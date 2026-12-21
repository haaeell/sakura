<?php

namespace Tests\Feature;

use App\Http\Controllers\Clinic;
use App\Models\User;
use App\Support\LabReference;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ClinicTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.debug' => true]);
        $_ENV['DEMO_PASSWORD'] = 'testing-only-1234';
        $this->seed();
    }

    public function asRole($role)
    {
        $this->actingAs(User::whereRole($role)->firstOrFail());
    }

    public function test_access()
    {
        $this->get('/')->assertRedirect('/login');
        foreach (Clinic::ROLES as $role => $name) {
            $this->post('/login', ['email' => $role.'@sakura.test', 'password' => env('DEMO_PASSWORD')])->assertRedirect('/');
            $this->get('/')->assertOk();
            foreach (['/master', '/daftar'] as $url) {
                $this->get($url)->assertStatus(in_array($role, ['superadmin', 'admin']) ? 200 : 403);
            }
            $this->post('/logout')->assertRedirect('/login');
        }
    }

    public function test_parallel()
    {
        Storage::fake('local');
        $this->asRole('admin');
        $ids = DB::table('catalog')->pluck('id', 'kind');
        $this->post('/daftar', ['name' => 'Pasien Uji', 'birth' => '2001-01-01', 'sex' => 'P', 'type' => 'MCU', 'inst' => $ids['inst'], 'doctor' => $ids['doctor'], 'package' => $ids['package'], 'pharmacy' => 'on'])->assertRedirect('/kunjungan/1');
        $this->assertDatabaseCount('tasks', 4);
        $this->get('/kunjungan/1')->assertOk();
        foreach (DB::table('tasks')->get() as $t) {
            $this->asRole($t->unit);
            $this->get('/')->assertSee('Pasien Uji');
            $this->get('/kunjungan/1')->assertOk();
            $data = [];
            foreach ((new Clinic)->fields($t->unit, json_decode(DB::table('visits')->value('order_data'), true)) as $fields) {
                foreach ($fields as $k => $f) {
                    $data[$k] = match ($f[1]) {
                        'choice' => 'Tidak','number' => '10','select' => $f[3][0], 'datetime-local' => '2026-01-01T12:30','doctor','rad' => DB::table('catalog')->where('kind', $f[1])->value('name'),default => 'Hasil uji'
                    };
                }
            }
            $post = ['version' => 0, 'status' => 'Selesai', 'd' => $data];
            if ($t->unit === 'radiologi') {
                $pic = $t->id;
                $post['photo'] = UploadedFile::fake()->createWithContent('test.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII='));
            }
            $this->post('/tugas/'.$t->id, $post)->assertSessionHasNoErrors()->assertRedirect();
            $this->asRole('dokter');
            $this->post('/tugas/'.$t->id, $post)->assertForbidden();
        }
        $this->get('/foto/'.$pic)->assertOk();
        $this->get('/kunjungan/1')->assertOk()->assertSee('Hasil uji')->assertSee('01/01/2026 · 12:30 WIB')->assertSee('4 dari 4 pemeriksaan selesai')->assertSee('Rujukan & indikator', false)->assertDontSee('if(filled(')->assertDontSee('Belum diisi')->assertDontSee('Simpan draft')->assertDontSee('Pemeriksaan belum lengkap');
        $this->asRole('lab');
        $this->get('/foto/'.$pic)->assertForbidden();
        $id = DB::table('tasks')->whereUnit('lab')->value('id');
        $this->post('/tugas/'.$id, ['status' => 'Revisi', 'version' => 1])->assertRedirect();
        $this->assertSame(DB::table('task_versions')->where('task_id', $id)->where('version', 1)->value('results'), DB::table('tasks')->find($id)->results);
        $this->assertDatabaseCount('task_versions', 5);
        $this->post('/tugas/'.$id, ['status' => 'Draft', 'version' => 1])->assertStatus(409);
    }

    public function test_umum()
    {
        $this->asRole('admin');
        $this->post('/daftar', ['name' => 'Uji', 'sex' => 'L', 'birth' => '2000-02-01', 'type' => 'Umum', 'items' => [1]])->assertRedirect('/kunjungan/1');
        $this->post('/daftar', ['patient_id' => 1, 'type' => 'Umum', 'items' => [1]])->assertRedirect('/kunjungan/2');
        $this->assertDatabaseCount('patients', 1);
        $this->assertDatabaseCount('tasks', 2);
        $this->asRole('radiologi');
        $this->get('/kunjungan/1')->assertForbidden();
        $this->asRole('lab');
        $this->post('/tugas/1', ['status' => 'Selesai', 'version' => 0])->assertSessionHasErrors('d.p1');
    }

    public function test_dashboard_filters_and_unit_scope()
    {
        $this->asRole('admin');
        $this->post('/daftar', ['name' => 'Pasien Dashboard', 'birth' => '1990-01-01', 'sex' => 'P', 'type' => 'Umum', 'items' => [1], 'pharmacy' => 'on'])->assertRedirect('/kunjungan/1');
        $this->post('/daftar', ['patient_id' => 1, 'type' => 'Umum', 'items' => [1]])->assertRedirect('/kunjungan/2');
        DB::table('tasks')->where('visit_id', 2)->update(['status' => 'Selesai']);
        $this->get('/?period=day')
            ->assertViewHas('summary', fn ($s) => $s->visits === 2 && $s->complete === 1 && $s->active === 1)
            ->assertViewHas('series', fn ($s) => array_sum($s['Harian']['Umum']) === 2)
            ->assertViewHas('progress', fn ($p) => $p['lab']->done === 1 && $p['lab']->total === 2);
        $this->get('/?view=patients&q=RM00001')->assertViewHas('visits', fn ($v) => $v->total() === 1 && $v->first()->id === 2);
        $this->get('/?status=active')->assertViewHas('visits', fn ($v) => $v->total() === 1 && $v->first()->id === 1);
        $this->get('/?status=complete')->assertViewHas('visits', fn ($v) => $v->total() === 1 && $v->first()->id === 2);
        $this->get('/?type=MCU')->assertDontSee('Pasien Dashboard');
        $this->asRole('farmasi');
        $this->get('/?unit=lab')->assertForbidden();
        $this->get('/')->assertViewHas('unit', 'farmasi')
            ->assertViewHas('summary', fn ($s) => $s->visits === 1 && $s->pending === 1)
            ->assertViewHas('tasks', fn ($t) => $t->flatten()->pluck('unit')->all() === ['farmasi'])
            ->assertDontSee('Aktivitas terbaru');
        $this->asRole('radiologi');
        $this->get('/?view=patients')->assertDontSee('Pasien Dashboard');
    }

    public function test_patient_directory_shows_older_patients_by_default(): void
    {
        $this->asRole('admin');
        $this->post('/daftar', ['name' => 'Pasien Lama', 'birth' => '1990-01-01', 'sex' => 'P', 'type' => 'Umum', 'items' => [1]])->assertRedirect('/kunjungan/1');
        DB::table('visits')->where('id', 1)->update(['created_at' => today()->subDays(3)]);
        $this->post('/daftar', ['name' => 'Pasien Hari Ini', 'birth' => '1992-01-01', 'sex' => 'L', 'type' => 'Umum', 'items' => [1]])->assertRedirect('/kunjungan/2');

        $this->get('/?view=patients')
            ->assertOk()
            ->assertViewHas('period', 'all')
            ->assertViewHas('visits', fn ($v) => $v->total() === 2)
            ->assertSee('Pasien Lama')
            ->assertSee('Semua waktu');
        $this->get('/?view=patients&period=day')
            ->assertViewHas('visits', fn ($v) => $v->total() === 1)
            ->assertDontSee('Pasien Lama');
        $this->get('/')->assertViewHas('period', 'day');
    }

    public function test_demo_and_reports()
    {
        Storage::fake('local');
        $this->freezeTime();
        $this->asRole('admin');
        $this->get('/laporan')->assertOk()->assertSee('Tidak ada kunjungan');
        $this->seed(DemoSeeder::class);
        $count = DB::table('visits')->count();
        $this->seed(DemoSeeder::class);
        $this->assertDatabaseCount('visits', $count);
        $this->assertDatabaseCount('patients', 128);
        $this->assertDatabaseHas('tasks', ['unit' => 'radiologi', 'status' => 'Revisi']);
        $date = today()->toDateString();
        $this->get("/laporan?from=$date&to=$date")->assertOk()
            ->assertViewHas('daily', fn ($rows) => $rows->count() === 1 && $rows->first()->total === 22);
        $this->get('/laporan?type=MCU')->assertViewHas('daily', fn ($rows) => $rows->sum('umum') === 0 && $rows->sum('mcu') > 0);
        $this->get('/laporan?from=2026-12-02&to=2026-12-01')->assertSessionHasErrors('to');
        $this->asRole('superadmin');
        $csv = $this->get('/laporan?format=csv')->assertOk()->assertDownload()->streamedContent();
        $this->assertStringContainsString('Laboratorium', $csv);
        $this->assertStringContainsString($date, $csv);
        $this->asRole('lab');
        $this->get('/laporan')->assertForbidden();
        $this->get('/laporan?format=csv')->assertForbidden();
    }

    public function test_lab_verification_and_visit_snapshot()
    {
        $this->asRole('admin');
        $master = ['kind' => 'test', 'name' => 'Parameter simulasi', 'price' => 0, 'category' => 'Simulasi', 'mode' => 'angka', 'unit' => 'demo', 'ref' => ['1', '5', '2,5', '6'], 'verified' => true];
        $this->post('/master', $master)->assertSessionHasNoErrors();
        $id = DB::table('catalog')->where('name', $master['name'])->value('id');
        $master['id'] = $id;
        $url = "/master/$id/rujukan";
        $current = fn () => app(Clinic::class)->catalog()[$id];
        $revision = fn () => hash('sha256', json_encode([$master['name'], $current()->data]));
        $this->assertFalse($current()->data['verified']);
        $this->post('/daftar', ['name' => 'Simulasi', 'birth' => '2000-01-01', 'sex' => 'P', 'type' => 'Umum', 'items' => [$id]])->assertRedirect('/kunjungan/1');
        $approve = ['decision' => 'approve', 'revision' => $revision(), 'confirmed' => 'on'];
        $this->post($url, $approve)->assertForbidden();
        $this->asRole('superadmin');
        $this->get("/master?kind=test&edit=$id")->assertOk()->assertSee('Verifikasi rujukan');
        $this->post($url, ['confirmed' => 'no'] + $approve)->assertSessionHasErrors('confirmed');
        $this->post($url, $approve)->assertSessionHasNoErrors();
        $this->post($url, $approve)->assertSessionHasErrors('revision');
        $this->assertTrue($current()->data['verified']);
        $this->post('/master', ['price' => 100] + $master)->assertSessionHasNoErrors();
        $this->assertTrue($current()->data['verified']);
        $this->post('/daftar', ['patient_id' => 1, 'type' => 'Umum', 'items' => [$id]])->assertRedirect('/kunjungan/2');
        $this->post($url, ['decision' => 'revoke', 'revision' => $revision()])->assertSessionHasNoErrors();
        $this->assertFalse($current()->data['verified']);
        $this->post($url, ['revision' => $revision()] + $approve)->assertSessionHasNoErrors();
        $this->post('/master', ['ref' => ['8', '5', '2', '6']] + $master)->assertSessionHasNoErrors();
        $this->assertFalse($current()->data['verified']);
        $this->post($url, ['revision' => $revision()] + $approve)->assertSessionHasErrors('ref');
        $this->asRole('lab');
        $this->get('/kunjungan/1')->assertDontSee('data-low=', false);
        $this->get('/kunjungan/2')->assertSee('data-low="2.5"', false);
        $this->post('/tugas/2', ['version' => 0, 'status' => 'Selesai', 'd' => ['p'.$id => '7']])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('events', ['action' => 'Hasil lab di luar rujukan', 'subject' => 2]);
        $this->asRole('dokter');
        $this->get('/kunjungan/2')->assertSee('H · Tinggi')->assertSee('Informasikan ke dokter pemeriksa')->assertSee('Parameter simulasi</strong>: 7 demo <span class="badge Revisi">H · Tinggi', false)->assertDontSee('Simpan draft');
        $this->get('/?view=doctor')->assertOk()->assertSee('1 di luar rujukan');
    }

    public function test_lab_flags_for_inclusive_and_single_limits()
    {
        $test = ['mode' => 'angka', 'ref' => ['0', '5', null, '6']];
        LabReference::validate($test);
        $range = LabReference::describe($test, 'L');
        foreach (['-1' => 'L', '0' => 'N', '5' => 'N', '6' => 'H', '' => null, 'abc' => null] as $value => $expected) {
            $this->assertSame($expected, LabReference::flag($range, $value));
        }
        $this->assertSame('N', LabReference::flag(LabReference::describe($test, 'P'), 0));
        $this->assertSame('H', LabReference::flag(LabReference::describe($test, 'P'), 7));
        $this->assertNull(LabReference::flag(['label' => 'Simulasi'], 3));
        $this->assertNull(LabReference::describe($test, '?'));
        $tests = [7 => ['name' => 'Simulasi', 'mode' => 'angka', 'verified' => true, 'ref' => ['0', '5', null, '6'], 'unit' => 'mg/dL']];
        $this->assertSame([], LabReference::findings($tests, [], 'L'));
        $this->assertSame([], LabReference::findings($tests, ['p7' => '3'], 'L'));
        $high = LabReference::findings($tests, ['p7' => '7'], 'L');
        $this->assertSame('H', $high[0]['flag']);
        $low = LabReference::findings($tests, ['p7' => '-1'], 'L');
        $this->assertSame('L', $low[0]['flag']);
        $this->assertSame([], LabReference::findings([7 => ['name' => 'Simulasi', 'mode' => 'angka', 'ref' => ['0', '5', null, '6']]], ['p7' => '7'], 'L'));
    }

    public function test_reference_import_and_registration_search()
    {
        $this->asRole('admin');
        $catalog = app(Clinic::class)->catalog()->keyBy('name');
        $this->assertSame('fL', $catalog['MCV']->data['unit']);
        $this->assertFalse($catalog['MPV']->data['verified']);
        $this->assertSame(['1', '4', '1', '4'], $catalog['Eosinofil']->data['ref']);
        $this->assertSame([null, null, null, null], $catalog['LDL Kolesterol']->data['ref']);
        $this->get('/master?kind=test&edit='.$catalog['MPV']->id)->assertOk()->assertSee('Sysmex XN-10');
        $this->post('/daftar', ['name' => 'Nama Simulasi', 'nik' => '1111111111111111', 'birth' => '2000-06-01', 'sex' => 'P', 'type' => 'Umum', 'items' => [$catalog['MCV']->id]])->assertRedirect('/kunjungan/1');
        foreach (['Simulasi', 'RM00001', '1111111111111111'] as $query) {
            $this->getJson('/daftar?find='.$query)->assertOk()->assertExactJson([['name' => 'Nama Simulasi', 'birth' => '2000-06-01', 'sex' => 'P', 'id' => 1]]);
        }
        $this->getJson('/daftar?find=NamaTidakAda')->assertExactJson([]);
        $this->asRole('lab');
        $this->getJson('/daftar?find=RM00001')->assertForbidden();
    }
}
