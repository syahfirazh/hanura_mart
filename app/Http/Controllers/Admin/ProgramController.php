<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\District;
use App\Models\Program;
use App\Services\ProgramReportService;
use App\Support\Audit;
use App\Support\Fmt;
use App\Support\Geo;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Admin: membuat & mengatur Program (event partai di daerah). Kasir program ada di ProgramPosController. */
class ProgramController extends Controller
{
    public function __construct(protected ProgramReportService $report)
    {
    }

    public function index(Request $request)
    {
        $q = Program::with(['district', 'dapil'])->latest('starts_on')->latest('id');
        if ($s = $request->query('status')) {
            $q->where('status', $s);
        }
        if ($t = trim((string) $request->query('q'))) {
            $q->where(fn ($w) => $w->where('name', 'like', "%{$t}%")->orWhere('venue', 'like', "%{$t}%"));
        }
        $programs = $q->paginate(10)->withQueryString();
        return view('admin.programs.index', ['programs' => $programs, 'totals' => $this->report->totalsFor($programs->pluck('id'))]);
    }

    public function create()
    {
        return view('admin.programs.form', ['program' => new Program(['status' => 'active', 'starts_on' => today()]), 'districts' => District::with('dapil')->orderBy('name')->get()]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $program = Program::create($data + ['created_by' => $request->user()->id]);
        Audit::record('PROGRAM_CREATE', "Program \"{$program->name}\" dibuat.", 'program', $program->id);
        return redirect()->route('admin.programs.show', $program)->with('success', 'Program dibuat. ' . ($program->isOpen() ? 'Kasir program siap digunakan.' : 'Aktifkan program agar kasirnya dapat dipakai.'));
    }

    public function show(Program $program)
    {
        $program->load(['district', 'dapil', 'creator']);
        $catalog = app(\App\Services\ProgramCatalogService::class);
        return view('admin.programs.show', [
            'program' => $program, 's' => $this->report->summary($program), 'orders' => $this->report->orders($program),
            'promos' => $catalog->promos($program), 'items' => $catalog->items($program),
        ]);
    }

    public function edit(Program $program)
    {
        return view('admin.programs.form', ['program' => $program, 'districts' => District::with('dapil')->orderBy('name')->get()]);
    }

    public function update(Request $request, Program $program)
    {
        $program->update($this->validated($request));
        Audit::record('PROGRAM_UPDATE', "Program \"{$program->name}\" diperbarui.", 'program', $program->id);
        return redirect()->route('admin.programs.show', $program)->with('success', 'Program diperbarui.');
    }

    public function setStatus(Request $request, Program $program)
    {
        $d = $request->validate(['status' => ['required', Rule::in(array_keys(Program::STATUS))]]);
        if ($d['status'] === 'active' && (!$program->address || !$program->venue)) {
            return back()->with('error', 'Lengkapi alamat & nama tempat program sebelum mengaktifkan.');
        }
        $pending = $program->orders()->where('payment_status', 'pending')->count();
        if (in_array($d['status'], ['finished', 'cancelled'], true) && $pending > 0) {
            return back()->with('error', "Masih ada {$pending} pembayaran QRIS yang menunggu. Selesaikan/batalkan dulu di kasir.");
        }
        $program->update(['status' => $d['status']]);
        Audit::record('PROGRAM_STATUS', "Program \"{$program->name}\" -> {$program->status_label}.", 'program', $program->id);
        return back()->with('success', 'Status program: ' . $program->status_label . '.');
    }

    /** Batalkan/hapus transaksi program (lunas -> refund & stok kembali; menunggu -> dibatalkan). */
    public function cancelOrder(Request $request, Program $program, \App\Models\Order $order, \App\Services\OrderService $orders)
    {
        abort_unless($order->channel === 'program' && $order->program_id === $program->id, 404);
        $d = $request->validate(['reason' => ['nullable', 'string', 'max:200']]);
        try {
            $orders->cancel($order, $d['reason'] ?? 'Dibatalkan admin dari program');
        } catch (\DomainException $e) {
            return back()->with('error', $e->getMessage());
        }
        return back()->with('success', 'Transaksi ' . $order->order_number . ' dibatalkan. Stok dikembalikan.');
    }

    public function destroy(Program $program)
    {
        if ($program->orders()->exists()) {
            return back()->with('error', 'Program sudah memiliki transaksi sehingga tidak dapat dihapus. Ubah statusnya menjadi Selesai/Dibatalkan.');
        }
        Audit::record('PROGRAM_DELETE', "Program \"{$program->name}\" dihapus.", 'program', $program->id);
        $program->delete();
        return redirect()->route('admin.programs.index')->with('success', 'Program dihapus.');
    }

    protected function validated(Request $request): array
    {
        $request->merge(['pic_phone' => preg_replace('/[\s\-]+/', '', (string) $request->input('pic_phone'))]);
        $d = $request->validate([
            'name'        => ['required', 'string', 'min:3', 'max:150'],
            'description' => ['nullable', 'string', 'max:2000'],
            'starts_on'   => ['required', 'date'],
            'ends_on'     => ['nullable', 'date', 'after_or_equal:starts_on'],
            'start_time'  => ['nullable', 'date_format:H:i'],
            'end_time'    => ['nullable', 'date_format:H:i'],
            'venue'       => ['required', 'string', 'max:150'],
            'district_id' => ['required', Rule::exists('districts', 'id')],
            'address'     => ['required', 'string', 'min:10', 'max:500'],
            'maps_url'    => ['nullable', 'url', 'max:500'],
            'latitude'    => ['nullable', 'numeric', 'between:-90,90'],
            'longitude'   => ['nullable', 'numeric', 'between:-180,180'],
            'pic_name'    => ['nullable', 'string', 'max:120'],
            'pic_phone'   => ['nullable', 'regex:' . Fmt::PHONE_REGEX],
            'status'      => ['required', Rule::in(array_keys(Program::STATUS))],
            'notes'       => ['nullable', 'string', 'max:1000'],
        ], ['pic_phone.regex' => 'Format nomor telepon penanggung jawab tidak valid.', 'ends_on.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.']);

        $district = District::findOrFail($d['district_id']);
        $d['dapil_id'] = $district->dapil_id;
        if (empty($d['latitude']) || empty($d['longitude'])) {
            [$d['latitude'], $d['longitude']] = Geo::parseUrl($d['maps_url'] ?? null);
        }
        if (!empty($d['pic_phone'])) {
            $d['pic_phone'] = Fmt::normalizePhone($d['pic_phone']);
        }
        return $d;
    }
}
