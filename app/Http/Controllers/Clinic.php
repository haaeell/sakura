<?php

namespace App\Http\Controllers;

use App\Support\Access;
use App\Support\Audit;
use App\Support\LabReference;
use App\Support\ResultOptions;
use App\Support\SamplePlan;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class Clinic extends Controller
{
    const ROLES = ['superadmin' => 'Super Admin', 'admin' => 'Admin', 'perawat' => 'Perawat', 'lab' => 'Laboratorium', 'radiologi' => 'Radiologi', 'dokter' => 'Dokter', 'farmasi' => 'Farmasi'];

    const KINDS = ['test' => 'Pemeriksaan', 'package' => 'Paket MCU', 'inst' => 'Instansi', 'doctor' => 'Dokter', 'rad' => 'Radiologis'];

    public static function code($v)
    {
        return 'KSI'.date('ym', strtotime($v->created_at)).sprintf('%05d', $v->id);
    }

    public function index(Request $r)
    {
        $user = $r->user();
        abort_unless($user->can($r->input('view') === 'patients' ? 'patients.view' : 'dashboard.view'), 403);
        if ($r->input('view') === 'doctor') {
            abort_unless($user->can('doctor.view') && $user->can('doctor.monitoring'), 403);
        }
        $allowed = Access::units($user);
        $units = ['perawat' => 'heart-pulse', 'lab' => 'flask-conical', 'radiologi' => 'scan-line', 'farmasi' => 'pill'];
        $r->validate([
            'unit' => ['nullable', Rule::in(array_keys($units))],
            'view' => 'nullable|in:patients,doctor',
            'inst' => 'nullable|string', 'q' => 'nullable|string', 'type' => 'nullable|string',
            'status' => 'nullable|string', 'period' => 'nullable|in:all,day,week,month,year',
        ]);
        $units = array_intersect_key($units, array_flip($allowed));
        if ($r->filled('unit')) {
            abort_unless(isset($units[$r->unit]), 403);
        }
        $unit = $r->input('unit') ?: (count($allowed) === 1 ? $allowed[0] : null);
        $scope = DB::table('tasks')->whereIn('unit', $unit ? [$unit] : $allowed);
        $aggregate = (clone $scope)->groupBy('visit_id')->selectRaw("visit_id, count(*) total, sum(case when status='Selesai' then 1 else 0 end) done, sum(case when status='Belum' then 1 else 0 end) waiting");
        $q = DB::table('visits as v')->joinSub($aggregate, 'a', 'a.visit_id', 'v.id');
        $institutions = (clone $q)->distinct()->pluck('v.order_data->inst as institution')->filter()->sort();
        $periods = ['all' => 'Semua waktu', 'day' => 'Hari ini', 'week' => 'Minggu ini', 'month' => 'Bulan ini', 'year' => 'Tahun ini'];
        $period = $r->input('period', $r->input('view') === 'patients' ? 'all' : 'day');
        $start = match ($period) {
            'day' => today(), 'week' => today()->startOfWeek(), 'month' => today()->startOfMonth(),
            'year' => today()->startOfYear(), default => null
        };
        $chartQuery = clone $q;
        if ($start) {
            $q->where('v.created_at', '>=', $start);
        }
        $summary = (clone $q)->selectRaw("count(*) visits, count(case when v.type='MCU' then 1 end) mcu,
            count(case when a.done=a.total then 1 end) complete,
            count(case when a.waiting=a.total then 1 end) pending")->first();
        $summary->active = $summary->visits - $summary->complete;
        $summary->working = $summary->active - $summary->pending;
        $progress = (clone $scope)->whereIn('visit_id', (clone $q)->select('v.id'))->groupBy('unit')
            ->selectRaw("unit,count(*) total,count(case when status='Selesai' then 1 end) done")->get()->keyBy('unit');
        $series = $unit || $r->input('view') === 'patients' ? [] : $this->visitSeries($chartQuery);
        $q->join('patients as p', 'p.id', 'v.patient_id')->select('v.*', 'p.name', 'a.done', 'a.total');
        if ($r->filled('inst')) {
            $q->where('v.order_data->inst', (string) $r->string('inst'));
        }
        match ($r->input('status')) {
            'complete' => $q->whereColumn('done', 'total'),
            'active' => $q->whereColumn('done', '<', 'total'),
            'pending' => $q->whereColumn('waiting', 'total'),
            'working' => $q->whereColumn('waiting', '<', 'total')->whereColumn('done', '<', 'total'),
            'Draft','Revisi','Belum','Selesai' => $q->whereIn('v.id', (clone $scope)->where('status', $r->status)->select('visit_id')),
            default => null
        };
        if ($r->filled('date')) {
            $q->whereDate('v.created_at', $r->validate(['date' => 'date_format:Y-m-d'])['date']);
        }
        if ($r->filled('type')) {
            $q->where('v.type', (string) $r->string('type'));
        }
        if ($r->filled('q')) {
            $s = trim($r->string('q'));
            $q->where(function ($b) use ($s) {
                $b->where('p.name', 'like', "%$s%")->orWhere('p.nik', $s);
                if (preg_match('/^KSI\d{4}(\d+)$/i', $s, $m)) {
                    $b->orWhere('v.id', (int) $m[1]);
                }
                if (preg_match('/^RM(\d+)$/i', $s, $m)) {
                    $b->orWhere('p.id', (int) $m[1]);
                }
            });
        }
        if ($r->input('view') === 'patients') {
            // Show each patient once, using the latest matching visit in the authorized scope.
            $latest = (clone $q)->select(DB::raw('max(v.id)'))->groupBy('v.patient_id');
            $q->whereIn('v.id', $latest);
        }
        $visits = $q->orderByDesc('v.id')->paginate(10)->withQueryString();
        $tasks = $scope->whereIn('visit_id', $visits->pluck('id'))->get()->groupBy('visit_id');
        $sexes = DB::table('patients')->whereIn('id', $visits->pluck('patient_id'))->pluck('sex', 'id');
        foreach ($visits as $visit) {
            $visit->order = json_decode($visit->order_data, true);
            $lab = collect($tasks[$visit->id] ?? [])->firstWhere('unit', 'lab');
            $visit->abnormal = $lab
                ? LabReference::findings($visit->order['tests'] ?? [], json_decode($lab->results ?? '{}', true), (string) ($sexes[$visit->patient_id] ?? ''))
                : [];
            if ($unit) {
                $task = $tasks[$visit->id]->first();
                $fields = collect($this->fields($unit, $visit->order))->collapse()->filter(fn ($f) => $f[2] ?? false);
                $visit->filled = collect(json_decode($task->results ?? '{}', true))->only($fields->keys())->filter(fn ($value) => filled($value))->count();
                $visit->required = $fields->count();
            }
        }
        $events = $user->can('activity-logs.view') ? DB::table('events')->whereNotIn('action', ['Lihat hasil', 'Lihat foto'])->latest('id')->limit(6)->get() : collect();

        return view('home', compact('visits', 'tasks', 'units', 'unit', 'institutions', 'periods', 'period', 'summary', 'progress', 'series', 'events'));
    }

    private function visitSeries($query): array
    {
        $series = [];
        foreach (['Harian' => 24, 'Mingguan' => 7, 'Bulanan' => today()->daysInMonth, 'Tahunan' => 12] as $name => $size) {
            $series[$name] = ['Umum' => array_fill(0, $size, 0), 'MCU' => array_fill(0, $size, 0)];
        }
        $week = today()->startOfWeek();
        $end = $week->copy()->endOfWeek();
        $hours = $query->where('v.created_at', '>=', min(today()->startOfYear(), $week))
            ->selectRaw('substr(v.created_at,1,13) as bucket, v.type, count(*) as amount')
            ->groupBy('bucket', 'v.type')->cursor();
        foreach ($hours as $row) {
            $time = Carbon::parse($row->bucket.':00:00');
            if ($time->isToday()) {
                $series['Harian'][$row->type][$time->hour] += $row->amount;
            }
            if ($time->between($week, $end)) {
                $series['Mingguan'][$row->type][$time->dayOfWeekIso - 1] += $row->amount;
            }
            if ($time->isCurrentMonth()) {
                $series['Bulanan'][$row->type][$time->day - 1] += $row->amount;
            }
            if ($time->isCurrentYear()) {
                $series['Tahunan'][$row->type][$time->month - 1] += $row->amount;
            }
        }

        return $series;
    }

    public function catalog()
    {
        return DB::table('catalog')->where('active', true)->orderBy('name')->get()->map(function ($i) {
            $i->data = json_decode($i->data, true);

            return $i;
        })->keyBy('id');
    }

    public function master()
    {
        if (request()->boolean('users')) {
            abort_unless(auth()->user()->can('users.view'), 403);

            return redirect('/users');
        }
        $kind = request('kind', 'test');
        abort_unless(is_string($kind) && isset(Access::MASTERS[$kind]), 404);
        $module = Access::MASTERS[$kind];
        abort_unless(auth()->user()->can("$module.view"), 403);
        if (request('edit')) {
            abort_unless(auth()->user()->canAny(["$module.update", "$module.verify"]), 403);
        }

        return view('master', ['cat' => $this->catalog()]);
    }

    public function saveMaster(Request $r)
    {

        $kind = $r->validate(['kind' => ['required', Rule::in(array_keys(self::KINDS))]])['kind'];
        $id = $r->integer('id');
        $module = Access::MASTERS[$kind];
        abort_unless($r->user()->can("$module.view") && $r->user()->can($module.($id ? '.update' : '.create')), 403);
        $name = $r->validate(['name' => ['required', 'string', 'max:160', Rule::unique('catalog')->where('kind', $kind)->ignore($id)]])['name'];
        $data = [];
        if (in_array($kind, ['test', 'package'])) {
            $data = $r->validate(['price' => 'required|integer|min:0|max:999999999']);
        }
        if ($kind === 'test') {
            $data += $r->validate(['category' => 'required|string|max:100', 'mode' => 'required|in:teks,angka,foto', 'department' => 'nullable|in:lab,radiologi', 'specimen' => 'nullable|string|max:80', 'result_options' => 'nullable|string|max:1000', 'unit' => 'nullable|string|max:50', 'ref' => 'nullable|array|list|max:4', 'ref.*' => 'nullable|string|max:80']);
            $data['department'] = ($data['department'] ?? null) ?: SamplePlan::department(['category' => $data['category'], 'mode' => $data['mode']]);
            if ($data['mode'] === 'foto' && $data['department'] !== 'radiologi') {
                throw ValidationException::withMessages(['department' => 'Hasil foto hanya untuk radiologi.']);
            }
            $data['specimen'] = $data['department'] === 'lab' ? (($data['specimen'] ?? null) ?: SamplePlan::specimen(['name' => $name, 'category' => $data['category']])) : null;
            $data['result_options'] = $data['mode'] === 'teks' ? array_values(array_unique(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $data['result_options'] ?? ''))))) : [];
            if ($data['mode'] === 'angka') {
                $data['ref'] = array_map(fn ($v) => filled($v) ? str_replace(',', '.', $v) : null, $data['ref'] ?? []);
            }
            $data['verified'] = false;
        }
        if ($kind === 'package') {
            $data['items'] = $this->items($r);
            $data['nurse'] = $r->boolean('nurse');
        }
        DB::transaction(function () use (&$id, $kind, $name, &$data) {
            $query = DB::table('catalog')->where(compact('kind', 'id'));
            if ($id) {
                $old = $query->lockForUpdate()->first();
                abort_unless($old, 404);
                if ($kind === 'test' && $old->name === $name) {
                    $previous = json_decode($old->data, true);
                    $fields = ['mode', 'category', 'unit', 'ref'];
                    if (collect($fields)->every(fn ($key) => ($previous[$key] ?? null) === ($data[$key] ?? null))) {
                        $data = array_replace($previous, $data);
                        $data['verified'] = $previous['verified'] ?? false;
                    }
                }
            }
            $row = compact('kind', 'name') + ['data' => json_encode($data)];
            if ($id) {
                $query->update($row);
            } else {
                $id = DB::table('catalog')->insertGetId($row);
            }
            Audit::record(Access::MASTERS[$kind], isset($old) ? 'Edit master' : 'Tambah master', $id);
        });

        if ($kind === 'test' && $data['mode'] !== 'foto') {
            return redirect('/master?kind=test&edit='.$id)->with('ok', $data['verified'] ? 'Pemeriksaan tersimpan. Verifikasi tetap berlaku.' : 'Pemeriksaan tersimpan. Rujukan perlu diverifikasi sebelum digunakan.');
        }

        return redirect('/master?kind='.$kind)->with('ok', 'Data master tersimpan.');
    }

    public function verifyReference(Request $r, int $id)
    {
        abort_unless($r->user()->can('examinations.view'), 403);
        $input = $r->validate(['revision' => 'required|string', 'decision' => 'required|in:approve,revoke']);
        $approve = $input['decision'] === 'approve';
        if ($approve) {
            $r->validate(['confirmed' => 'accepted']);
        }
        DB::transaction(function () use ($id, $input, $approve) {
            $query = DB::table('catalog')->where(['id' => $id, 'kind' => 'test', 'active' => true]);
            $row = $query->lockForUpdate()->first();
            abort_unless($row, 404);
            $data = json_decode($row->data, true);
            if ($input['revision'] !== hash('sha256', json_encode([$row->name, $data]))) {
                throw ValidationException::withMessages(['revision' => 'Data sudah berubah. Periksa ulang rujukan terbaru.']);
            }
            if ($approve) {
                LabReference::validate($data);
                $data['verified_by'] = Auth::id();
                $data['verified_at'] = now()->toDateTimeString();
            } else {
                unset($data['verified_by'],$data['verified_at']);
            }
            $data['verified'] = $approve;
            $query->update(['data' => json_encode($data)]);
            Audit::record('examinations', $approve ? 'Verifikasi rujukan' : 'Cabut verifikasi', $id);
        });

        return redirect("/master?kind=test&edit=$id")->with('ok', $approve ? 'Rujukan terverifikasi untuk pendaftaran baru.' : 'Verifikasi dicabut untuk pendaftaran baru.');
    }

    public function items($r)
    {
        return $r->validate(['items' => 'required|array|min:1', 'items.*' => ['required', 'integer', 'distinct', Rule::exists('catalog', 'id')->where('kind', 'test')->where('active', 1)]])['items'];
    }

    public function register(Request $r)
    {
        abort_unless($r->user()->can('patients.view'), 403);
        $patients = collect();
        $query = DB::table('patients')->select('id', 'name', 'birth', 'sex');
        if ($r->filled('find')) {
            $s = trim($r->validate(['find' => 'string|max:150'])['find']);
            if (preg_match('/^(?:RM)?(\d+)$/i', $s, $match)) {
                if (strlen($s) === 16 && ctype_digit($s)) {
                    $query->where('nik', $s);
                } else {
                    $query->where('id', (int) $match[1]);
                }
            } else {
                $query->where('name', 'like', '%'.str_replace(['%', '_'], '', $s).'%');
            }
            $patients = $query->orderBy('name')->limit(30)->get();
        }
        if ($r->expectsJson()) {
            return response()->json($patients)->header('Cache-Control', 'private, no-store');
        }
        $selected = old('patient_id') ? DB::table('patients')->select('id', 'name', 'birth', 'sex')->find((int) old('patient_id')) : null;

        return view('register', ['cat' => $this->catalog(), 'patients' => $patients, 'selectedPatient' => $selected]);
    }

    public function store(Request $r)
    {
        abort_unless($r->user()->can('registrations.view') && $r->user()->can('patients.view'), 403);
        if (! $r->filled('patient_id')) {
            abort_unless($r->user()->can('patients.create'), 403);
        }
        $type = $r->validate(['type' => 'required|in:Umum,MCU', 'patient_id' => 'nullable|integer|min:1|exists:patients,id'])['type'];
        $cat = $this->catalog();
        $order = ['inst' => '', 'doctor' => '', 'package' => '', 'tests' => []];
        $units = [];
        if ($type === 'MCU') {
            foreach (['inst', 'doctor', 'package'] as $k) {
                $i = $cat->get($r->integer($k));
                if (! $i || $i->kind !== $k) {
                    throw ValidationException::withMessages([$k => 'Lengkapi pilihan MCU.']);
                }
                $order[$k] = $i->name;
            }
            $ids = $i->data['items'];
            $order['price'] = $i->data['price'];
            $nurse = $i->data['nurse'];
        } else {
            $ids = $this->items($r);
            $order['price'] = 0;
            $nurse = $r->boolean('nurse');
        }
        foreach ($ids as $id) {
            $test = $cat->get($id);
            abort_unless($test && $test->kind === 'test', 422);
            $order['tests'][$id] = ['name' => $test->name] + array_diff_key($test->data, ['reference_source' => true]);
            $units[] = SamplePlan::department(['name' => $test->name] + $test->data);
            if ($type === 'Umum') {
                $order['price'] += $test->data['price'];
            }
        }
        if ($nurse) {
            $units[] = 'perawat';
        }
        if ($r->boolean('pharmacy')) {
            $units[] = 'farmasi';
        }
        $id = DB::transaction(function () use ($r, $order, $type, $units) {
            $pid = $r->integer('patient_id');
            if (! $pid) {
                $patient = $r->validate(['name' => 'required|string|max:150', 'birth' => 'required|date_format:Y-m-d|before_or_equal:today', 'sex' => 'required|in:L,P', 'nik' => 'nullable|digits:16|unique:patients']);
                $patient['profile'] = json_encode($r->validate(['phone' => 'nullable|string|max:25', 'address' => 'nullable|string|max:500', 'place' => 'nullable|string|max:80', 'job' => 'nullable|string|max:100', 'marital' => 'nullable|string|max:60']));
                $pid = DB::table('patients')->insertGetId($patient);
            }
            $id = DB::table('visits')->insertGetId(['patient_id' => $pid, 'type' => $type, 'order_data' => json_encode($order), 'created_at' => now(), 'updated_at' => now()]);
            foreach (array_unique($units) as $unit) {
                DB::table('tasks')->insert(['visit_id' => $id, 'unit' => $unit, 'created_at' => now(), 'updated_at' => now()]);
            }
            SamplePlan::createForVisit($id, $order);
            Audit::record('registrations', 'Pendaftaran pasien', $id);

            return $id;
        });

        $authorized = DB::table('tasks')->where('visit_id', $id)->whereIn('unit', Access::units($r->user()))->exists();

        return redirect($authorized ? "/kunjungan/$id" : '/daftar')->with('ok', 'Pendaftaran tersimpan dan tugas sudah dibagikan.');
    }

    public function fields($unit, $order)
    {
        if ($unit === 'lab') {
            $fields = [];
            foreach ($order['tests'] as $k => $test) {
                if (SamplePlan::department($test) === 'lab') {
                    $options = ResultOptions::forTest($test);
                    $fields[$test['category']]['p'.$k] = [$test['name'].' '.($test['unit'] ?? ''), $test['mode'] === 'angka' ? 'number' : ($options ? 'select' : 'text'), true, $options];
                }
            }

            return $fields;
        }
        if ($unit === 'radiologi') {
            $tests = collect($order['tests'] ?? [])->filter(fn ($test) => SamplePlan::department($test) === 'radiologi');
            $fields = [];
            if ($tests->contains(fn ($test) => $test['mode'] === 'foto')) {
                $fields['Radiologi'] = ['rad' => ['Radiologis', 'rad', true], 'note' => ['Catatan hasil', 'textarea', true]];
            }
            foreach ($tests as $id => $test) {
                if ($test['mode'] === 'foto') {
                    continue;
                }
                $options = ResultOptions::forTest($test);
                $fields[$test['category']]['p'.$id] = [$test['name'].' '.($test['unit'] ?? ''), $test['mode'] === 'angka' ? 'number' : ($options ? 'select' : 'text'), true, $options];
            }

            return $fields;
        }
        if ($unit === 'farmasi') {
            return ['Pelayanan obat' => ['drug' => ['Nama obat', 'text', true], 'qty' => ['Jumlah', 'number', true], 'usage' => ['Aturan pakai', 'textarea', true], 'note' => ['Catatan', 'textarea']]];
        }
        $fields = [];
        foreach (['Tekanan darah tinggi', 'Hilang kesadaran', 'Kencing manis', 'Kejang', 'Vertigo', 'Prosedur jantung', 'Stroke', 'Asma', 'Penyakit ginjal', 'Hepatitis', 'Penyakit kelamin', 'Malaria', 'Penyakit lambung', 'Kanker', 'Kelainan mental', 'Pernah operasi'] as $i => $name) {
            $fields['Riwayat penyakit']['h'.$i] = [$name, 'choice', true];
        }
        $fields['Riwayat penyakit']['detail'] = ['Keterangan riwayat', 'textarea'];
        foreach (['Kebiasaan dan gaya hidup', 'Imunisasi', 'Penyakit keluarga'] as $i => $title) {
            $fields['Riwayat lainnya']['other'.$i] = [$title, 'textarea'];
        }
        foreach (['Tinggi (cm)', 'Berat (kg)', 'Sistolik', 'Diastolik', 'Nadi', 'Suhu (°C)', 'Frekuensi napas', 'SpO₂ (%)'] as $i => $name) {
            $fields['Pemeriksaan fisik']['f'.$i] = [$name, 'number', $i < 2];
        }
        $fields['Pemeriksaan penunjang'] = ['support' => ['Hasil EKG, audiometri atau lainnya', 'textarea']];
        $fields['Pemeriksaan dokter'] = ['doctor' => ['Dokter pemeriksa', 'doctor', true], 'time' => ['Waktu pemeriksaan', 'datetime-local', true], 'complaint' => ['Keluhan', 'textarea'], 'note' => ['Catatan', 'textarea'], 'advice' => ['Saran', 'textarea'], 'conclusion' => ['Kesimpulan', 'textarea', true]];

        return $fields;
    }

    public function show(Request $r, $id)
    {
        $user = $r->user();
        $allowed = Access::units($user);
        $printing = $r->boolean('print');
        $fullPrint = $user->can('registrations.print') || ($user->can('doctor.view') && $user->can('doctor.print'));
        $printUnits = $fullPrint ? $allowed : array_filter($allowed, fn ($unit) => $user->can(Access::UNITS[$unit].'.print'));
        $v = DB::table('visits')->find($id);
        abort_unless($v, 404);
        $p = DB::table('patients')->find($v->patient_id);
        $order = json_decode($v->order_data, true);
        $tasks = DB::table('tasks')->where('visit_id', $id)->whereIn('unit', $printing ? $printUnits : $allowed)->get();
        abort_if($tasks->isEmpty(), 403);
        $canPrint = $tasks->whereIn('unit', $printUnits)->isNotEmpty();
        Audit::record('patients', $printing ? 'Buka cetak hasil' : 'Lihat hasil', $v->id);
        foreach ($tasks as $t) {
            $t->fields = $this->fields($t->unit, $order);
            $t->data = json_decode($t->results ?? '{}', true);
            $t->writer = DB::table('users')->where('id', $t->author)->value('name');
            $t->abnormal = $t->unit === 'lab'
                ? LabReference::findings($order['tests'] ?? [], $t->data, $p->sex)
                : [];
        }
        $cat = $this->catalog();
        $history = $user->canAny(['doctor.history', 'patients.history']) ? DB::table('visits')->whereIn('id', DB::table('tasks')->whereIn('unit', $allowed)->select('visit_id'))->where('patient_id', $p->id)->where('id', '<>', $id)->orderByDesc('id')->get() : collect();

        return view('visit', compact('v', 'p', 'order', 'tasks', 'cat', 'history', 'canPrint', 'printing'));
    }

    public function save(Request $r, $id)
    {
        $t = DB::table('tasks')->find($id);
        abort_unless($t, 404);
        $module = Access::UNITS[$t->unit];
        $user = $r->user();
        abort_unless($user->can("$module.view"), 403);
        if ($r->input('status') === 'Revisi') {
            abort_unless($user->can("$module.revise"), 403);
        } else {
            abort_unless(Access::writable($t), 403);
            if ($r->input('status') === 'Selesai') {
                abort_unless($user->can("$module.complete"), 403);
            }
            if ($r->hasFile('photo')) {
                abort_unless($t->unit === 'radiologi' && $user->can('radiology.upload'), 403);
            }
        }
        $order = json_decode(DB::table('visits')->find($t->visit_id)->order_data, true);
        $status = $r->validate(['status' => 'required|in:Draft,Selesai,Revisi', 'version' => 'required|integer|min:0'])['status'];
        if (($t->status === 'Selesai') !== ($status === 'Revisi')) {
            abort(409, 'Muat ulang halaman.');
        }
        $rules = [];
        $labels = [];
        foreach ($this->fields($t->unit, $order) as $group) {
            foreach ($group as $key => $f) {
                $labels["d.$key"] = $f[0];
                $rules["d.$key"] = [($status === 'Selesai' && ($f[2] ?? false)) ? 'required' : 'nullable', match ($f[1]) {
                    'number' => 'numeric','datetime-local' => 'date_format:Y-m-d\\TH:i','choice' => 'in:Ya,Tidak',
                    'select' => Rule::in($f[3]),
                    'doctor','rad' => Rule::exists('catalog', 'name')->where('kind', $f[1]),
                    default => 'string'
                }, $f[1] === 'number' ? ($t->unit === 'lab' ? 'numeric' : 'gt:0') : 'max:5000'];
            }
        }
        if ($t->unit === 'radiologi') {
            $hasPhotoExam = collect($order['tests'] ?? [])->contains(fn ($test) => SamplePlan::department($test) === 'radiologi' && $test['mode'] === 'foto');
            $rules['photo'] = $hasPhotoExam
                ? [(! $t->photo && $status === 'Selesai') ? 'required' : 'nullable', 'file', 'mimes:jpg,jpeg,png', 'max:8192']
                : ['prohibited'];
        }
        $values = $r->validate($rules, ['required' => ':attribute wajib diisi.'], $labels);
        $data = $status === 'Revisi' ? json_decode($t->results, true) : ($values['d'] ?? []);
        if ($t->unit === 'perawat' && ! empty($data['f0']) && ! empty($data['f1'])) {
            $data['imt'] = round($data['f1'] / (($data['f0'] / 100) ** 2), 2);
        }
        $photo = $t->photo;
        if ($status !== 'Revisi' && isset($values['photo'])) {
            $photo = $values['photo']->store('rontgen', 'local');
            abort_unless($photo, 500);
        }
        DB::transaction(function () use ($r, $t, $data, $photo, $status, $order) {
            $ok = DB::table('tasks')->where('id', $t->id)->where('version', $r->integer('version'))->update(['status' => $status, 'results' => json_encode($data), 'author' => Auth::id(), 'updated_at' => now(), 'photo' => $photo, 'version' => $t->version + 1]);
            abort_unless($ok, 409, 'Data sudah diperbarui. Muat ulang halaman.');
            DB::table('task_versions')->insert(['task_id' => $t->id, 'version' => $t->version + 1, 'author' => Auth::id(), 'results' => json_encode($data), 'photo' => $photo, 'status' => $status, 'created_at' => now()]);
            Audit::record(Access::UNITS[$t->unit], match ($status) {
                'Selesai' => 'Selesaikan pemeriksaan','Revisi' => 'Buka revisi',default => $t->version ? 'Edit hasil' : 'Input hasil'
            }, $t->id, ['before' => [$t->status, $t->version], 'after' => [$status, $t->version + 1]]);
            if ($photo !== $t->photo) {
                Audit::record('radiology', 'Unggah foto', $t->id);
            }
            if ($t->unit === 'lab' && $status === 'Selesai') {
                $sex = DB::table('visits')->join('patients', 'patients.id', 'visits.patient_id')->where('visits.id', $t->visit_id)->value('sex');
                $findings = LabReference::findings($order['tests'] ?? [], $data, (string) $sex);
                if ($findings) {
                    $summary = array_map(fn ($f) => $f['name'].': '.$f['value'].' '.$f['unit'].' ('.$f['flag'].' · '.$f['label'].')', $findings);
                    Audit::record('laboratory', 'Hasil lab di luar rujukan', $t->id, ['after' => implode('; ', $summary)]);
                }
            }
        });

        return back()->with('ok', 'Status pemeriksaan diperbarui.');
    }

    public function photo($id)
    {
        abort_unless(auth()->user()->can('patients.view'), 403);
        $t = DB::table('tasks')->where('unit', 'radiologi')->find($id);
        abort_unless($t?->photo, 404);

        Audit::record('radiology', 'Lihat foto', $t->id);

        return Storage::disk('local')->response($t->photo, null, ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function labBarcode(Request $r, $id)
    {
        abort_unless($r->user()->can('laboratory.view'), 403);
        $v = DB::table('visits')->find($id);
        abort_unless($v, 404);
        $task = DB::table('tasks')->where(['visit_id' => $id, 'unit' => 'lab'])->first();
        abort_unless($task, 404);
        $p = DB::table('patients')->find($v->patient_id);
        $order = json_decode($v->order_data, true);
        $samples = DB::table('samples')->where('visit_id', $id)->orderBy('id')->get();
        abort_if($samples->isEmpty(), 404);
        if ($r->filled('sample')) {
            $samples = $samples->where('id', $r->integer('sample'));
            abort_if($samples->isEmpty(), 404);
        }
        Audit::record('laboratory', 'Cetak barcode lab', $v->id);

        return view('lab.barcode', compact('v', 'p', 'order', 'task', 'samples'));
    }

    public function sample(Request $r, $id)
    {
        abort_unless($r->user()->can('laboratory.view'), 403);
        $sample = DB::table('samples')->find($id);
        abort_unless($sample, 404);
        $v = DB::table('visits')->find($sample->visit_id);
        $p = DB::table('patients')->find($v->patient_id);
        $order = json_decode($v->order_data, true);
        $tests = collect(json_decode($sample->tests, true))->map(fn ($testId) => $order['tests'][$testId]['name'] ?? null)->filter()->values();
        $task = DB::table('tasks')->where(['visit_id' => $v->id, 'unit' => 'lab'])->firstOrFail();
        Audit::record('laboratory', 'Lihat sampel', $sample->id);

        return view('lab.sample', compact('sample', 'v', 'p', 'tests', 'task'));
    }

    public function addSampleContainer(Request $r, $id)
    {
        abort_unless($r->user()->can('laboratory.create'), 403);
        $newId = DB::transaction(function () use ($id) {
            $source = DB::table('samples')->where('id', $id)->lockForUpdate()->first();
            abort_unless($source, 404);
            DB::table('samples')->where(['visit_id' => $source->visit_id, 'specimen' => $source->specimen])->orderBy('id')->lockForUpdate()->first();
            $sequence = DB::table('samples')->where(['visit_id' => $source->visit_id, 'specimen' => $source->specimen])->max('sequence') + 1;
            $newId = DB::table('samples')->insertGetId([
                'visit_id' => $source->visit_id,
                'specimen' => $source->specimen,
                'sequence' => $sequence,
                'tests' => $source->tests,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            Audit::record('laboratory', 'Tambah wadah sampel', $newId);

            return $newId;
        });

        return redirect('/sampel/'.$newId)->with('ok', 'Wadah baru dibuat dengan Sample ID berbeda.');
    }

    public function scanLab(Request $r)
    {
        abort_unless($r->user()->can('laboratory.view'), 403);

        return view('lab.scan', ['code' => trim((string) $r->query('code', ''))]);
    }

    public function scanLabFind(Request $r)
    {
        abort_unless($r->user()->can('laboratory.view'), 403);
        $code = strtoupper(trim($r->validate(['code' => 'required|string|max:40'])['code']));
        $id = preg_match('/^SMP(\d+)$/', $code, $match) ? (int) $match[1] : null;
        $sample = $id ? DB::table('samples')->find($id) : null;
        if (! $sample || $code !== SamplePlan::code($sample->id)) {
            return redirect('/scan-lab?code='.urlencode($code))->withErrors(['code' => 'Sample ID tidak ditemukan. Periksa kode pada label sampel.']);
        }
        Audit::record('laboratory', 'Scan barcode lab', $sample->id);

        return redirect('/sampel/'.$sample->id)->with('ok', 'Data sampel ditemukan.');
    }
}
