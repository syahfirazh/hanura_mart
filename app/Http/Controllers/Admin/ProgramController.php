<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Dapil;
use App\Models\District;
use App\Models\Order;
use App\Models\Program;
use App\Services\ProgramCatalogService;
use App\Services\ProgramReportService;
use App\Services\ProgramStockService;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ProgramController extends Controller
{
    public function __construct(
        protected ProgramCatalogService $catalog,
        protected ProgramReportService $report,
    ) {
    }

    public function index(Request $request)
    {
        $query = Program::with(['district', 'dapil'])->latest('starts_on')->latest('id');

        if ($q = trim((string) $request->query('q'))) {
            $query->where(fn ($w) => $w->where('name', 'like', "%{$q}%")
                ->orWhere('venue', 'like', "%{$q}%")
                ->orWhere('address', 'like', "%{$q}%"));
        }

        if ($status = $request->query('status')) {
            if (array_key_exists($status, Program::STATUS)) {
                $query->where('status', $status);
            }
        }

        $programs = $query->paginate(12)->withQueryString();
        $totals = [];
        foreach ($programs as $p) {
            $raw = (array) $this->report->summary($p);

            $tx = $raw['tx']
                ?? $raw['transactions']
                ?? $raw['tx_count']
                ?? $raw['orders_count']
                ?? $raw['count']
                ?? null;

            $qty = $raw['qty']
                ?? $raw['items_qty']
                ?? $raw['sold_qty']
                ?? $raw['total_qty']
                ?? null;

            $revenue = $raw['revenue']
                ?? $raw['sales']
                ?? $raw['total_sales']
                ?? $raw['omzet']
                ?? $raw['total']
                ?? null;

            if ($tx === null || $qty === null || $revenue === null) {
                $paidOrders = Order::query()
                    ->with('items')
                    ->where('channel', 'program')
                    ->where('program_id', $p->id)
                    ->where('payment_status', 'paid')
                    ->get();

                $tx = $tx ?? $paidOrders->count();
                $qty = $qty ?? (int) $paidOrders->sum(fn ($o) => (int) $o->items->sum('qty'));
                $revenue = $revenue ?? (int) $paidOrders->sum('grand_total');
            }

            $totals[$p->id] = [
                'tx'      => (int) $tx,
                'qty'     => (int) $qty,
                'revenue' => (int) $revenue,
            ];
        }

        return view('admin.programs.index', compact('programs', 'totals'));
    }

    public function create()
    {
        return view('admin.programs.form', [
            'program'   => new Program(['status' => 'draft']),
            'districts' => District::orderBy('name')->get(),
            'dapils'    => Dapil::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules());

        $program = Program::create($this->payload($request, $data));
        Audit::record('PROGRAM_CREATE', "Program \"{$program->name}\" dibuat.", 'program', $program->id);

        return redirect()->route('admin.programs.show', $program)->with('success', "Program \"{$program->name}\" berhasil dibuat.");
    }

    public function show(Program $program)
    {
        $program->load(['district', 'dapil']);
        $items = $this->catalog->items($program);
        $promos = $this->catalog->promos($program);
        $s = (array) $this->report->summary($program);
        $orders = Order::query()
            ->where('channel', 'program')
            ->where('program_id', $program->id)
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.programs.show', compact('program', 'items', 'promos', 's', 'orders'));
    }

    public function edit(Program $program)
    {
        return view('admin.programs.form', [
            'program'   => $program,
            'districts' => District::orderBy('name')->get(),
            'dapils'    => Dapil::orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Program $program)
    {
        $data = $request->validate($this->rules($program));

        $program->update($this->payload($request, $data, $program));
        Audit::record('PROGRAM_UPDATE', "Program \"{$program->name}\" diperbarui.", 'program', $program->id);

        return redirect()->route('admin.programs.show', $program)->with('success', "Program \"{$program->name}\" berhasil diperbarui.");
    }

    public function setStatus(Request $request, Program $program)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(Program::STATUS))],
        ]);

        $program->update(['status' => $data['status']]);
        Audit::record('PROGRAM_STATUS', "Status program \"{$program->name}\" diubah menjadi {$data['status']}.", 'program', $program->id);

        return back()->with('success', 'Status program diperbarui menjadi ' . $program->status_label . '.');
    }

    public function destroy(Program $program)
    {
        if ($program->orders()->exists()) {
            return back()->with('error', 'Program sudah memiliki riwayat transaksi sehingga tidak dapat dihapus.');
        }

        $name = $program->name;
        $program->delete();
        Audit::record('PROGRAM_DELETE', "Program \"{$name}\" dihapus.", 'program', null);

        return redirect()->route('admin.programs.index')->with('success', "Program \"{$name}\" berhasil dihapus.");
    }

    public function cancelOrder(Request $request, Program $program, Order $order)
    {
        abort_unless($order->channel === 'program' && $order->program_id === $program->id, 404);

        DB::transaction(function () use ($order) {
            $locked = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            if ($locked->status === 'cancelled') {
                return;
            }
            $locked->load('items');
            foreach ($locked->items as $line) {
                if ($line->program_item_id) {
                    $item = \App\Models\ProgramItem::find($line->program_item_id);
                    if ($item) {
                        ProgramStockService::move($item, (int) $line->qty, 'in', "Pembatalan pesanan {$locked->order_number}");
                    }
                }
            }
            $locked->update([
                'status'         => 'cancelled',
                'payment_status' => $locked->payment_status === 'paid' ? $locked->payment_status : 'failed',
            ]);
        });

        Audit::record('PROGRAM_ORDER_CANCEL', "Pesanan program {$order->order_number} dibatalkan.", 'order', $order->id);

        return back()->with('success', "Pesanan {$order->order_number} berhasil dibatalkan.");
    }

    protected function rules(?Program $program = null): array
    {
        return [
            'name'        => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:2000'],
            'starts_on'   => ['required', 'date'],
            'ends_on'     => ['nullable', 'date', 'after_or_equal:starts_on'],
            'start_time'  => ['nullable', 'string', 'max:20'],
            'end_time'    => ['nullable', 'string', 'max:20'],
            'venue'       => ['required', 'string', 'max:150'],
            'district_id' => ['nullable', 'exists:districts,id'],
            'dapil_id'    => ['nullable', 'exists:dapils,id'],
            'address'     => ['required', 'string', 'max:1000'],
            'latitude'    => ['nullable', 'numeric', 'between:-90,90'],
            'longitude'   => ['nullable', 'numeric', 'between:-180,180'],
            'maps_url'    => ['nullable', 'string', 'max:500'],
            'pic_name'    => ['nullable', 'string', 'max:120'],
            'pic_phone'   => ['nullable', 'string', 'max:30'],
            'status'      => ['required', Rule::in(array_keys(Program::STATUS))],
            'notes'       => ['nullable', 'string', 'max:1000'],
        ];
    }

    protected function payload(Request $request, array $data, ?Program $existing = null): array
    {
        return [
            'name'        => $data['name'],
            'description' => $data['description'] ?? null,
            'starts_on'   => $data['starts_on'],
            'ends_on'     => $data['ends_on'] ?? null,
            'start_time'  => $data['start_time'] ?? null,
            'end_time'    => $data['end_time'] ?? null,
            'venue'       => $data['venue'],
            'district_id' => $data['district_id'] ?? null,
            'dapil_id'    => $data['dapil_id'] ?? null,
            'address'     => $data['address'],
            'latitude'    => $data['latitude'] ?? null,
            'longitude'   => $data['longitude'] ?? null,
            'maps_url'    => $data['maps_url'] ?? null,
            'pic_name'    => $data['pic_name'] ?? null,
            'pic_phone'   => $data['pic_phone'] ?? null,
            'status'      => $data['status'],
            'notes'       => $data['notes'] ?? null,
            'created_by'  => $existing?->created_by ?? auth()->id(),
        ];
    }
}