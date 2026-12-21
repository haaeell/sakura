<?php

namespace App\Http\Controllers;

use App\Support\LabReference;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class Clinic extends Controller
{
    const ROLES = ['superadmin' => 'Super Admin', 'admin' => 'Admin', 'perawat' => 'Perawat', 'lab' => 'Laboratorium', 'radiologi' => 'Radiologi', 'dokter' => 'Dokter', 'farmasi' => 'Farmasi'];

    const KINDS = ['test' => 'Pemeriksaan', 'package' => 'Paket MCU', 'inst' => 'Instansi', 'doctor' => 'Dokter', 'rad' => 'Radiologis'];

    public function allow(...$roles)
    {
        $role = Auth::user()->role;
        abort_unless($role === 'superadmin' || in_array($role, $roles, true), 403);

        return $role;
    }

    public function logEvent($action)
    {
        DB::table('events')->insert(['user_id' => Auth::id(), 'action' => $action, 'created_at' => now()]);
    }

    public function login(Request $r)
    {
        $credentials = $r->validate(['email' => 'required|email', 'password' => 'required|string']);
        if (! Auth::attempt($credentials)) {
            return back()->withErrors(['email' => 'Email atau kata sandi salah.']);
        }
        $r->session()->regenerate();

        return redirect('/');
    }

    public function logout(Request $r)
    {
        Auth::logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();

        return redirect('/login');
    }

    public function user(Request $r)
    {
        $this->allow();
        $v = $r->validate(['email' => 'required|email|unique:users', 'name' => 'required|string|max:100', 'password' => 'required|string|min:12|max:72', 'role' => ['required', Rule::in(array_keys(self::ROLES))]]);
        DB::table('users')->insert(['password' => Hash::make($v['password']), 'role' => $v['role']] + $v);
        $this->logEvent('Tambah pengguna '.$v['email']);

        return back()->with('ok', 'Akun dibuat.');
    }

    public static function code($v)
    {
        return 'KSI'.date('ym', strtotime($v->created_at)).sprintf('%05d', $v->id);
    }

    public function index(Request $r)
    {
        $role = $this->allow(...array_keys(self::ROLES));
        $units = ['perawat' => 'heart-pulse', 'lab' => 'flask-conical', 'radiologi' => 'scan-line', 'farmasi' => 'pill'];
        $r->validate([
            'unit' => ['nullable', Rule::in(array_keys($units))],
            'view' => 'nullable|in:patients,doctor',
            'inst' => 'nullable|string', 'q' => 'nullable|string', 'type' => 'nullable|string',
            'status' => 'nullable|string', 'period' => 'nullable|in:all,day,week,month,year',
        ]);
        $unit = isset($units[$role]) ? $role : (isset($units[$r->input('unit', '')]) ? $r->unit : null);
        $scope = DB::table('tasks')->when($unit, fn ($b) => $b->where('unit', $unit));
        $aggregate = (clone $scope)->groupBy('visit_id')->selectRaw("visit_id, count(*) total, sum(case when status='Selesai' then 1 else 0 end) done, sum(case when status='Belum' then 1 else 0 end) waiting");
        $q = DB::table('visits as v')->joinSub($aggregate, 'a', 'a.visit_id', 'v.id');
        $institutions = (clone $q)->distinct()->pluck('v.order_data->inst as institution')->filter()->sort();
        $periods = ['all' => 'Semua waktu', 'day' => 'Hari ini', 'week' => 'Minggu ini', 'month' => 'Bulan ini', 'year' => 'Tahun ini'];
        $period = $r->input('period', 'all');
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
        foreach ($visits as $visit) {
            $visit->order = json_decode($visit->order_data, true);
            if ($unit) {
                $task = $tasks[$visit->id]->first();
                $fields = collect($this->fields($unit, $visit->order))->collapse()->filter(fn ($f) => $f[2] ?? false);
                $visit->filled = collect(json_decode($task->results ?? '{}', true))->only($fields->keys())->filter(fn ($value) => filled($value))->count();
                $visit->required = $fields->count();
            }
        }
        $events = in_array($role, ['admin', 'superadmin']) ? DB::table('events')->latest('id')->limit(6)->get() : collect();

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
        $this->allow('admin');

        return view('master', ['cat' => $this->catalog()]);
    }

    public function saveMaster(Request $r)
    {
        $this->allow('admin');
        $kind = $r->validate(['kind' => ['required', Rule::in(array_keys(self::KINDS))]])['kind'];
        $id = $r->integer('id');
        $name = $r->validate(['name' => ['required', 'string', 'max:160', Rule::unique('catalog')->where('kind', $kind)->ignore($id)]])['name'];
        $data = [];
        if (in_array($kind, ['test', 'package'])) {
            $data = $r->validate(['price' => 'required|integer|min:0|max:999999999']);
        }
        if ($kind === 'test') {
            $data += $r->validate(['category' => 'required|string|max:100', 'mode' => 'required|in:teks,angka,foto', 'unit' => 'nullable|string|max:50', 'ref' => 'nullable|array|list|max:4', 'ref.*' => 'nullable|string|max:80']);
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
                        $data = ['price' => $data['price']] + $previous;
                    }
                }
            }
            $row = compact('kind', 'name') + ['data' => json_encode($data)];
            if ($id) {
                $query->update($row);
            } else {
                $id = DB::table('catalog')->insertGetId($row);
            }
            $this->logEvent("Master $kind #$id");
        });

        if ($kind === 'test' && $data['mode'] !== 'foto') {
            return redirect('/master?kind=test&edit='.$id)->with('ok', $data['verified'] ? 'Pemeriksaan tersimpan. Verifikasi tetap berlaku.' : 'Pemeriksaan tersimpan. Rujukan perlu diverifikasi sebelum digunakan.');
        }

        return redirect('/master?kind='.$kind)->with('ok', 'Data master tersimpan.');
    }

    public function verifyReference(Request $r, int $id)
    {
        $this->allow();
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
            $this->logEvent(($approve ? 'Verifikasi' : 'Cabut verifikasi')." rujukan #$id ".$row->name);
        });

        return redirect("/master?kind=test&edit=$id")->with('ok', $approve ? 'Rujukan terverifikasi untuk pendaftaran baru.' : 'Verifikasi dicabut untuk pendaftaran baru.');
    }

    public function items($r)
    {
        return $r->validate(['items' => 'required|array|min:1', 'items.*' => ['required', 'integer', 'distinct', Rule::exists('catalog', 'id')->where('kind', 'test')->where('active', 1)]])['items'];
    }

    public function register(Request $r)
    {
        $this->allow('admin');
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
        $this->allow('admin');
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
            $units[] = $test->data['mode'] === 'foto' ? 'radiologi' : 'lab';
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
            $this->logEvent("Pendaftaran #$id");

            return $id;
        });

        return redirect("/kunjungan/$id")->with('ok', 'Pendaftaran tersimpan dan tugas sudah dibagikan.');
    }

    public function fields($unit, $order)
    {
        if ($unit === 'lab') {
            $fields = [];
            foreach ($order['tests'] as $k => $test) {
                if ($test['mode'] !== 'foto') {
                    $fields[$test['category']]['p'.$k] = [$test['name'].' '.$test['unit'], $test['mode'] === 'angka' ? 'number' : 'text', true];
                }
            }

            return $fields;
        }
        if ($unit === 'radiologi') {
            return ['Rontgen' => ['rad' => ['Radiologis', 'rad', true], 'note' => ['Catatan hasil', 'textarea', true]]];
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

    public function show($id)
    {
        $role = $this->allow(...array_keys(self::ROLES));
        $v = DB::table('visits')->find($id);
        abort_unless($v, 404);
        $p = DB::table('patients')->find($v->patient_id);
        $order = json_decode($v->order_data, true);
        $tasks = DB::table('tasks')->where('visit_id', $id)->get();
        if (! in_array($role, ['admin', 'superadmin', 'dokter'])) {
            $tasks = $tasks->where('unit', $role);
            abort_if($tasks->isEmpty(), 403);
        }
        foreach ($tasks as $t) {
            $t->fields = $this->fields($t->unit, $order);
            $t->data = json_decode($t->results ?? '{}', true);
            $t->writer = DB::table('users')->where('id', $t->author)->value('name');
        }
        $cat = $this->catalog();
        $history = in_array($role, ['admin', 'superadmin', 'dokter']) ? DB::table('visits')->where('patient_id', $p->id)->where('id', '<>', $id)->orderByDesc('id')->get() : collect();

        return view('visit', compact('v', 'p', 'order', 'tasks', 'cat', 'history'));
    }

    public function save(Request $r, $id)
    {
        $t = DB::table('tasks')->find($id);
        abort_unless($t, 404);
        abort_unless(Auth::user()->role === $t->unit, 403);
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
                    'doctor','rad' => Rule::exists('catalog', 'name')->where('kind', $f[1]),
                    default => 'string'
                }, $f[1] === 'number' ? ($t->unit === 'lab' ? 'numeric' : 'gt:0') : 'max:5000'];
            }
        }
        if ($t->unit === 'radiologi') {
            $rules['photo'] = [(! $t->photo && $status === 'Selesai') ? 'required' : 'nullable', 'file', 'mimes:jpg,jpeg,png', 'max:8192'];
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
        DB::transaction(function () use ($r, $t, $data, $photo, $status) {
            $ok = DB::table('tasks')->where('id', $t->id)->where('version', $r->integer('version'))->update(['status' => $status, 'results' => json_encode($data), 'author' => Auth::id(), 'updated_at' => now(), 'photo' => $photo, 'version' => $t->version + 1]);
            abort_unless($ok, 409, 'Data sudah diperbarui. Muat ulang halaman.');
            DB::table('task_versions')->insert(['task_id' => $t->id, 'version' => $t->version + 1, 'author' => Auth::id(), 'results' => json_encode($data), 'photo' => $photo, 'status' => $status, 'created_at' => now()]);
            $this->logEvent("Tugas #$t->id $status versi ".($t->version + 1));
        });

        return back()->with('ok', 'Status pemeriksaan diperbarui.');
    }

    public function photo($id)
    {
        $this->allow('dokter', 'radiologi', 'admin');
        $t = DB::table('tasks')->where('unit', 'radiologi')->find($id);
        abort_unless($t?->photo, 404);

        return Storage::disk('local')->response($t->photo, null, ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }
}
