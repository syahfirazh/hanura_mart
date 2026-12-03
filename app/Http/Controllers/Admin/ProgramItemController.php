<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Program;
use App\Models\ProgramItem;
use App\Services\ProgramCatalogService;
use App\Services\ProgramStockService;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/**
 * Barang KHUSUS program (tambah / ubah / hapus / stok). Tidak berhubungan dengan
 * produk online maupun POS kasir toko. Dapat dipakai dari halaman program maupun layar kasir (JSON).
 */
class ProgramItemController extends Controller
{
    public function __construct(protected ProgramCatalogService $catalog)
    {
    }

    protected function respond(Request $request, Program $program, string $message, int $status = 200)
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => $message] + $this->catalog->bundle($program), $status);
        }
        return back()->with($status >= 400 ? 'error' : 'success', $message);
    }

    protected function rules(Program $program, ?ProgramItem $item = null): array
    {
        return [
            'name'    => ['required', 'string', 'min:2', 'max:150', Rule::unique('program_items', 'name')->where('program_id', $program->id)->whereNull('deleted_at')->ignore($item?->id)],
            'unit'    => ['required', 'string', 'max:30'],
            'price'   => ['required', 'integer', 'min:0', 'max:100000000'],
            'stock'   => ['required', 'integer', 'min:0', 'max:1000000'],
            'sku'     => ['nullable', 'string', 'max:40'],
            'barcode' => ['nullable', 'string', 'max:40'],
            'image'   => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function index(Program $program)
    {
        $program->load('district');
        return view('admin.programs.items', ['program' => $program, 'items' => $this->catalog->items($program)]);
    }

    public function store(Request $request, Program $program)
    {
        $d = $request->validate($this->rules($program), ['name.unique' => 'Barang dengan nama ini sudah ada di program ini.']);
        $item = DB::transaction(function () use ($request, $program, $d) {
            $item = ProgramItem::create([
                'program_id' => $program->id, 'name' => $d['name'], 'unit' => $d['unit'], 'price' => $d['price'],
                'sku' => $d['sku'] ?? null, 'barcode' => $d['barcode'] ?? null, 'stock' => 0, 'brought' => 0,
                'image' => $request->file('image')?->store('program-items', 'public'),
                'is_active' => $request->has('is_active') ? $request->boolean('is_active') : true,
            ]);
            if ($d['stock'] > 0) {
                ProgramStockService::move($item, (int) $d['stock'], 'initial', 'Stok awal (dibawa ke program)');
            }
            return $item;
        });
        Audit::record('PROGRAM_ITEM', "Barang program \"{$item->name}\" ditambahkan ({$program->name}).", 'program', $program->id);
        return $this->respond($request, $program, 'Barang ditambahkan.');
    }

    public function update(Request $request, Program $program, ProgramItem $item)
    {
        abort_unless($item->program_id === $program->id, 404);
        $d = $request->validate($this->rules($program, $item), ['name.unique' => 'Barang dengan nama ini sudah ada di program ini.']);
        DB::transaction(function () use ($request, $item, $d) {
            $locked = ProgramItem::whereKey($item->id)->lockForUpdate()->first();
            $data = [
                'name' => $d['name'], 'unit' => $d['unit'], 'price' => $d['price'],
                'sku' => $d['sku'] ?? null, 'barcode' => $d['barcode'] ?? null,
                'is_active' => $request->has('is_active') ? $request->boolean('is_active') : $locked->is_active,
            ];
            if ($file = $request->file('image')) {
                if ($locked->image) {
                    Storage::disk('public')->delete($locked->image);
                }
                $data['image'] = $file->store('program-items', 'public');
            }
            $locked->update($data);
            $diff = (int) $d['stock'] - (int) $locked->stock;
            if ($diff !== 0) {
                ProgramStockService::move($locked, $diff, $diff > 0 ? 'in' : 'out', 'Penyesuaian stok oleh admin');
            }
        });
        Audit::record('PROGRAM_ITEM', "Barang program \"{$item->name}\" diubah ({$program->name}).", 'program', $program->id);
        return $this->respond($request, $program, 'Barang diperbarui.');
    }

    public function destroy(Request $request, Program $program, ProgramItem $item)
    {
        abort_unless($item->program_id === $program->id, 404);
        if ($item->orderItems()->exists()) {
            $item->update(['is_active' => false]);
            $item->delete();   // soft delete: riwayat penjualan program tetap utuh
            $msg = 'Barang sudah pernah terjual sehingga diarsipkan (riwayat tetap ada).';
        } else {
            if ($item->image) {
                Storage::disk('public')->delete($item->image);
            }
            $item->forceDelete();
            $msg = 'Barang dihapus.';
        }
        Audit::record('PROGRAM_ITEM', "Barang program \"{$item->name}\" dihapus ({$program->name}).", 'program', $program->id);
        return $this->respond($request, $program, $msg);
    }

    /** Data awal untuk modal kasir. */
    public function data(Program $program)
    {
        return response()->json($this->catalog->bundle($program));
    }
}
