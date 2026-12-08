<?php

namespace App\Http\Controllers;

use App\Models\Reading;
use Carbon\Carbon;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $r)
    {
        $tz = config('app.timezone');
        $today = now($tz)->toDateString();
        $latest = Reading::max('measured_at');
        $latestGps = Reading::whereNotNull('lat')->max('measured_at');   // default peta: hari terakhir yang punya GPS
        $date = $r->query('date') ?: ($latestGps ? Carbon::parse($latestGps)->toDateString() : $today);

        $weigh = fn () => Reading::where('type', 'R')->where('grams', '>', 0);   // abaikan 0 dan nilai negatif (drift)
        $todayKg = $weigh()->whereDate('measured_at', $today)->sum('grams') / 1000;
        $monthKg = $weigh()->where('measured_at', '>=', now($tz)->startOfMonth())->sum('grams') / 1000;
        $monthN = $weigh()->where('measured_at', '>=', now($tz)->startOfMonth())->count();

        $series = $weigh()
            ->where('measured_at', '>=', now($tz)->subDays(29)->startOfDay())
            ->selectRaw('date(measured_at) as d, sum(grams) as g, count(*) as n')
            ->groupBy('d')->orderBy('d')->get();
        $daily = [
            'labels' => $series->pluck('d')->all(),
            'data'   => $series->map(fn ($x) => round($x->g / 1000, 2))->all(),
            'count'  => $series->map(fn ($x) => (int) $x->n)->all(),
            'avg'    => $series->map(fn ($x) => $x->n > 0 ? round(($x->g / $x->n) / 1000, 2) : 0)->all(),
        ];

        $dowTotals = array_fill(1, 7, 0.0);
        foreach ($weigh()->get(['measured_at', 'grams']) as $row) {
            if ($row->measured_at) {
                $dowTotals[$row->measured_at->dayOfWeekIso] += $row->grams / 1000;
            }
        }
        $weekly = [
            'labels' => ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'],
            'data'   => array_map(fn ($v) => round($v, 2), array_values($dowTotals)),
        ];

        $points = Reading::whereDate('measured_at', $date)->whereNotNull('lat')
            ->orderBy('measured_at')->orderBy('sheet_row')->limit(5000)->get()
            ->map(fn ($p) => [
                (float) $p->lat, (float) $p->lng, $p->type,
                $p->grams === null ? null : $p->grams / 1000,
                $p->measured_at->format('H:i:s'),
            ])->all();

        $min = config('sampah.tel_min_kg');
        $max = config('sampah.tel_max_kg');
        $status = $todayKg > $max ? ['Melebihi kapasitas', 'bad'] : ($todayKg >= $min ? ['Mendekati batas', 'warn'] : ['Dalam kapasitas', 'ok']);

        return view('dashboard', [
            'todayKg' => $todayKg, 'monthKg' => $monthKg, 'monthN' => $monthN,
            'latest' => $latest ? Carbon::parse($latest)->format(Carbon::parse($latest)->format('H:i') === '00:00' ? 'd M Y' : 'd M Y H:i') : null,            'daily' => $daily, 'weekly' => $weekly, 'points' => $points, 'date' => $date,
            'telMin' => $min, 'telMax' => $max, 'status' => $status,
            'pct' => min(100, round($todayKg / $max * 100)),
            'recent' => $weigh()->orderByDesc('measured_at')->orderByDesc('sheet_row')->limit(15)->get(),
        ]);
    }

    public function export(Request $r)
    {
        $q = Reading::where('type', 'R')->where('grams', '>', 100)->orderBy('measured_at');
        if ($r->filled('from')) $q->whereDate('measured_at', '>=', $r->query('from'));
        if ($r->filled('to')) $q->whereDate('measured_at', '<=', $r->query('to'));

        return response()->streamDownload(function () use ($q) {
            $o = fopen('php://output', 'w');
            fputcsv($o, ['Waktu', 'Perangkat', 'Berat (kg)', 'Latitude', 'Longitude'], ',', '"', '\\');
            $q->each(fn ($x) => fputcsv($o, [$x->measured_at, $x->device, $x->grams / 1000, $x->lat, $x->lng], ',', '"', '\\'));
            fclose($o);
        }, 'rekap-sampah.csv', ['Content-Type' => 'text/csv']);
    }
}
