<?php

namespace App\Http\Controllers;

use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    public function __invoke(Request $request, Clinic $clinic)
    {
        if ($request->boolean('print')) {
            abort_unless($request->user()->can('reports.print'), 403);
            Audit::record('reports', 'Buka cetak laporan');
        }
        $filters = $request->validate([
            'from' => 'sometimes|required|date_format:Y-m-d',
            'to' => 'sometimes|required|date_format:Y-m-d',
            'type' => 'nullable|in:MCU,Umum',
            'inst' => 'nullable|string|max:160',
            'format' => 'nullable|in:csv',
        ]);
        $from = $filters['from'] ?? today()->subDays(6)->toDateString();
        $to = $filters['to'] ?? today()->toDateString();
        if ($from > $to) {
            return redirect('/laporan')->withErrors(['to' => 'Tanggal akhir harus sama atau setelah tanggal awal.']);
        }
        $visits = DB::table('visits as v')->whereBetween('v.created_at', [$from.' 00:00:00', $to.' 23:59:59']);
        if ($request->filled('type')) {
            $visits->where('v.type', $filters['type']);
        }
        if ($request->filled('inst')) {
            $visits->where('v.order_data->inst', $filters['inst']);
        }
        $tasks = DB::table('tasks')->whereIn('visit_id', (clone $visits)->select('v.id'));
        $completion = (clone $tasks)->groupBy('visit_id')->selectRaw("visit_id, min(case when status='Selesai' then 1 else 0 end) as done");
        $daily = $visits->joinSub($completion, 'c', 'c.visit_id', 'v.id')
            ->selectRaw("date(v.created_at) as tanggal, count(*) as total,
                sum(case when v.type='Umum' then 1 else 0 end) as umum,
                sum(case when v.type='MCU' then 1 else 0 end) as mcu, sum(c.done) as selesai")
            ->groupByRaw('date(v.created_at)')->orderByDesc('tanggal')->get();
        $units = $tasks->groupBy('unit')->selectRaw("unit, count(*) as total, sum(case when status='Selesai' then 1 else 0 end) as done")->get()->keyBy('unit');
        if (($filters['format'] ?? null) === 'csv') {
            abort_unless($request->user()->can('reports.export'), 403);
            Audit::record('reports', 'Ekspor laporan');

            return response()->streamDownload(function () use ($daily, $units) {
                $file = fopen('php://output', 'w');
                fwrite($file, "\xEF\xBB\xBF");
                $line = fn ($data) => fputcsv($file, $data, ';', '"', '');
                $line(['Tanggal', 'Umum', 'MCU', 'Total kunjungan', 'Belum selesai', 'Selesai']);
                foreach ($daily as $day) {
                    $line([$day->tanggal, $day->umum, $day->mcu, $day->total, $day->total - $day->selesai, $day->selesai]);
                }
                $line([]);
                $line(['Divisi', 'Total tugas', 'Belum selesai', 'Selesai']);
                foreach ($units as $unit) {
                    $line([Clinic::ROLES[$unit->unit], $unit->total, $unit->total - $unit->done, $unit->done]);
                }
                fclose($file);
            }, "laporan-sakura-$from-$to.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
        }
        $institutions = DB::table('visits')->distinct()->pluck('order_data->inst as inst')->filter()->sort();

        return view('report', compact('from', 'to', 'daily', 'units', 'institutions'));
    }
}
