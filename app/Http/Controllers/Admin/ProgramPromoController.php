<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Program;
use App\Models\ProgramItem;
use App\Models\ProgramPromo;
use App\Services\ProgramCatalogService;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Promo KHUSUS program (tambah / ubah / hapus / aktif-nonaktif).
 * Terpisah dari menu Promo toko. Bisa dipakai dari halaman program (form biasa)
 * maupun dari layar Kasir Program (AJAX/JSON).
 */
class ProgramPromoController extends Controller
{
    public function __construct(protected ProgramCatalogService $catalog)
    {
    }

    protected function respond(Request $request, Program $program, string $message, int $status = 200)
    {
        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
            ] + $this->catalog->bundle($program), $status);
        }
        return back()->with($status >= 400 ? 'error' : 'success', $message);
    }

    protected function rules(Request $request, Program $program): array
    {
        return [
            // hanya barang milik PROGRAM INI (barang toko tidak dapat diberi promo di sini)
            'program_item_id' => ['required', Rule::exists('program_items', 'id')->where('program_id', $program->id)->whereNull('deleted_at')],
            'type'       => ['required', Rule::in(['percent', 'nominal'])],
            'value'      => ['required', 'integer', 'min:1', 'max:100000000'],
            'note'       => ['nullable', 'string', 'max:150'],
        ];
    }

    protected function checkValue(array $d): ?string
    {
        $item = ProgramItem::find($d['program_item_id']);
        if ($d['type'] === 'percent' && $d['value'] > 100) {
            return 'Persentase diskon maksimal 100.';
        }
        if ($d['type'] === 'nominal' && $d['value'] >= $item->price) {
            return 'Potongan nominal harus lebih kecil dari harga barang (' . \App\Support\Fmt::rp($item->price) . ').';
        }
        return null;
    }

    public function store(Request $request, Program $program)
    {
        $d = $request->validate($this->rules($request, $program));
        if ($err = $this->checkValue($d)) {
            return $request->expectsJson() ? response()->json(['message' => $err], 422) : back()->withInput()->with('error', $err);
        }
        $promo = ProgramPromo::updateOrCreate(
            ['program_id' => $program->id, 'program_item_id' => $d['program_item_id']],
            ['type' => $d['type'], 'value' => $d['value'], 'note' => $d['note'] ?? null, 'is_active' => true]
        );
        Audit::record('PROGRAM_PROMO', "Promo program \"{$program->name}\" untuk barang #{$promo->program_item_id} disimpan.", 'program', $program->id);
        return $this->respond($request, $program, $promo->wasRecentlyCreated ? 'Promo ditambahkan.' : 'Promo barang ini diperbarui.');
    }

    public function update(Request $request, Program $program, ProgramPromo $promo)
    {
        abort_unless($promo->program_id === $program->id, 404);
        $d = $request->validate([
            'type'  => ['required', Rule::in(['percent', 'nominal'])],
            'value' => ['required', 'integer', 'min:1', 'max:100000000'],
            'note'  => ['nullable', 'string', 'max:150'],
            'is_active' => ['nullable', 'boolean'],
        ]);
        if ($err = $this->checkValue($d + ['program_item_id' => $promo->program_item_id])) {
            return $request->expectsJson() ? response()->json(['message' => $err], 422) : back()->with('error', $err);
        }
        $promo->update(['type' => $d['type'], 'value' => $d['value'], 'note' => $d['note'] ?? null, 'is_active' => $request->has('is_active') ? $request->boolean('is_active') : $promo->is_active]);
        Audit::record('PROGRAM_PROMO', "Promo program \"{$program->name}\" diubah.", 'program', $program->id);
        return $this->respond($request, $program, 'Promo diperbarui.');
    }

    public function toggle(Request $request, Program $program, ProgramPromo $promo)
    {
        abort_unless($promo->program_id === $program->id, 404);
        $promo->update(['is_active' => !$promo->is_active]);
        return $this->respond($request, $program, 'Promo ' . ($promo->is_active ? 'diaktifkan.' : 'dinonaktifkan.'));
    }

    public function destroy(Request $request, Program $program, ProgramPromo $promo)
    {
        abort_unless($promo->program_id === $program->id, 404);
        $promo->delete();
        Audit::record('PROGRAM_PROMO', "Promo program \"{$program->name}\" dihapus.", 'program', $program->id);
        return $this->respond($request, $program, 'Promo dihapus.');
    }

    /** Data awal untuk modal promo di layar kasir. */
    public function data(Program $program)
    {
        return response()->json($this->catalog->bundle($program));
    }
}
