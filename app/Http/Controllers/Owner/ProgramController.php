<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Program;
use App\Services\ProgramReportService;
use Illuminate\Http\Request;

/**
- Owner: laporan Program (event) buatan admin. HANYA-LIHAT, tanpa grafik.
- Tidak ada aksi ubah data apa pun.
 */
class ProgramController extends Controller
{
    public function __construct(protected ProgramReportService $report)
    {
    }

    protected function filtered(Request $request)
    {
        $q = Program::with(['district', 'dapil']);
        if ($s = $request->query('status')) {
            $q->where('status', $s);
        }
        if ($t = trim((string) $request->query('q'))) {
            $q->where(fn ($w) => $w->where('name', 'like', "%{$t}%")->orWhere('venue', 'like', "%{$t}%"));
        }
        if ($f = $request->query('from')) {
            $q->whereDate('starts_on', '>=', $f);
        }
        if ($to = $request->query('to')) {
            $q->whereDate('starts_on', '<=', $to);
        }
        return $q;
    }

    public function index(Request $request)
    {
        $perPage = in_array((int) $request->query('per_page'), [10, 20, 50, 100], true)
            ? (int) $request->query('per_page')
            : 10;

        $all = $this->filtered($request)->pluck('id');
        $grand = collect($this->report->totalsFor($all));
        $programs = $this->filtered($request)
            ->latest('starts_on')
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();

        return view('owner.programs.index', [
            'programs' => $programs,
            'totals'   => $this->report->totalsFor($programs->pluck('id')),
            'grand'    => [
                'count'   => $all->count(),
                'tx'      => (int) $grand->sum('tx'),
                'revenue' => (int) $grand->sum('revenue'),
                'qty'     => (int) $grand->sum('qty'),
            ],
        ]);
    }

    public function show(Program $program)
    {
        $program->load(['district', 'dapil', 'creator']);
        return view('owner.programs.show', [
            'program' => $program,
            's'       => $this->report->summary($program),
            'orders'  => $this->report->orders($program, 20),
        ]);
    }
}