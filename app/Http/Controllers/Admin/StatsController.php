<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PageView;
use App\Support\StatsChart;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StatsController extends Controller
{
    private const MAX_DAYS = 366;

    public function index(Request $request): View
    {
        [$from, $to, $preset, $warning] = $this->range($request);
        $days = (int) $from->diffInDays($to) + 1;

        $requested = $request->query('kelompok');
        $group = in_array($requested, ['harian', 'bulanan'], true) ? $requested : ($days > 92 ? 'bulanan' : 'harian');

        $perDay = PageView::query()
            ->whereBetween('visited_at', [$from, $to])
            ->selectRaw('DATE(visited_at) as day, COUNT(*) as views, COUNT(DISTINCT visitor_hash) as visitors')
            ->groupBy('day')->orderBy('day')->get()->keyBy('day');

        // Deret harian lengkap (hari tanpa kunjungan = 0)
        $daily = [];
        foreach (CarbonPeriod::create($from->startOfDay(), $to->startOfDay()) as $date) {
            $key = $date->format('Y-m-d');
            $row = $perDay->get($key);
            $daily[$key] = ['date' => $date, 'views' => (int) ($row->views ?? 0), 'visitors' => (int) ($row->visitors ?? 0)];
        }

        if ($group === 'bulanan') {
            $series = collect($daily)->groupBy(fn ($d) => $d['date']->format('Y-m'))->map(fn ($rows, $key) => [
                'label' => Carbon::createFromFormat('Y-m', $key)->translatedFormat('M Y'),
                'views' => $rows->sum('views'), 'visitors' => $rows->sum('visitors'),
            ])->values();
        } else {
            $series = collect($daily)->map(fn ($d) => [
                'label' => $d['date']->translatedFormat($days > 31 ? 'd M' : 'd'),
                'full' => $d['date']->translatedFormat('l, d F Y'),
                'views' => $d['views'], 'visitors' => $d['visitors'],
            ])->values();
        }

        $totalViews = (int) collect($daily)->sum('views');
        $totalVisitors = (int) collect($daily)->sum('visitors');
        $peak = collect($daily)->sortByDesc('views')->first();

        $prevTo = $from->subSecond();
        $prevFrom = $prevTo->subDays($days - 1)->startOfDay();
        $previous = PageView::whereBetween('visited_at', [$prevFrom, $prevTo])->count();

        $inRange = fn () => PageView::query()->whereBetween('visited_at', [$from, $to]);

        return view('admin.stats.index', [
            'from' => $from, 'to' => $to, 'preset' => $preset, 'group' => $group, 'days' => $days, 'warning' => $warning,
            'chart' => StatsChart::build($series->pluck('label')->all(), $series->pluck('views')->all(), $series->pluck('visitors')->all()),
            'series' => $series,
            'totalViews' => $totalViews,
            'totalVisitors' => $totalVisitors,
            'average' => $days > 0 ? round($totalViews / $days, 1) : 0,
            'peak' => $peak && $peak['views'] > 0 ? $peak : null,
            'change' => $previous > 0 ? (int) round(($totalViews - $previous) / $previous * 100) : null,
            'previous' => $previous,
            'topPages' => $inRange()->select('page_path')->selectRaw('COUNT(*) as views, COUNT(DISTINCT visitor_hash) as visitors')
                ->groupBy('page_path')->orderByDesc('views')->limit(10)->get(),
            'referrers' => $inRange()->whereNotNull('referrer_domain')->select('referrer_domain')->selectRaw('COUNT(*) as views')
                ->groupBy('referrer_domain')->orderByDesc('views')->limit(8)->get(),
            'direct' => $inRange()->whereNull('referrer_domain')->count(),
        ]);
    }

    /** @return array{0: CarbonImmutable, 1: CarbonImmutable, 2: string, 3: ?string} */
    private function range(Request $request): array
    {
        $preset = (string) $request->query('rentang', '30');
        $warning = null;

        if ($preset === 'custom') {
            $from = $this->date((string) $request->query('dari'));
            $to = $this->date((string) $request->query('sampai'));

            if (! $from || ! $to) {
                $warning = 'Tanggal tidak valid; menampilkan 30 hari terakhir.';
            } elseif ($to->lt($from)) {
                $warning = 'Tanggal akhir tidak boleh sebelum tanggal awal; menampilkan 30 hari terakhir.';
            } elseif ($from->diffInDays($to) + 1 > self::MAX_DAYS) {
                $warning = 'Rentang maksimal '.self::MAX_DAYS.' hari; menampilkan 30 hari terakhir.';
            } else {
                return [$from->startOfDay(), $to->endOfDay(), 'custom', null];
            }
            $preset = '30';
        }

        $length = in_array($preset, ['7', '30', '90', '365'], true) ? (int) $preset : 30;
        $now = CarbonImmutable::now();

        return [$now->subDays($length - 1)->startOfDay(), $now->endOfDay(), (string) $length, $warning];
    }

    private function date(string $value): ?CarbonImmutable
    {
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }
        $date = CarbonImmutable::createFromFormat('!Y-m-d', $value);

        return $date && $date->format('Y-m-d') === $value ? $date : null;
    }
}
