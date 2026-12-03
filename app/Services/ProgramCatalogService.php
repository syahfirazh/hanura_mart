<?php

namespace App\Services;

use App\Models\Program;
use App\Models\ProgramItem;
use App\Models\ProgramPromo;
use Illuminate\Support\Facades\DB;

/** Data barang & promo KHUSUS satu program (terpisah dari produk toko). */
class ProgramCatalogService
{
    /** Barang untuk layar kasir (aktif saja). */
    public function products(Program $program): array
    {
        $promos = ProgramPromo::where('program_id', $program->id)->where('is_active', true)->get()->keyBy('program_item_id');
        return ProgramItem::where('program_id', $program->id)->where('is_active', true)->orderBy('name')->get()->map(function ($p) use ($promos) {
            $promo = $promos->get($p->id);
            return [
                'id'          => $p->id,
                'name'        => $p->name,
                'sku'         => $p->sku,
                'barcode'     => $p->barcode,
                'unit'        => $p->unit,
                'image'       => $p->image_url,
                'category_id' => 0,
                'price'       => (int) $p->price,
                'final_price' => (int) ($promo?->applyTo((int) $p->price) ?? $p->price),
                'promo'       => $promo?->value_label,
                'stock'       => (int) $p->stock,
                'low'         => $p->is_low_stock,
            ];
        })->values()->all();
    }

    /** Daftar barang untuk pengelolaan (semua, termasuk nonaktif) + jumlah terjual. */
    public function items(Program $program): array
    {
        $sold = DB::table('order_items as oi')->join('orders as o', 'o.id', '=', 'oi.order_id')
            ->where('o.program_id', $program->id)->where('o.payment_status', 'paid')->whereNotNull('oi.program_item_id')
            ->selectRaw('oi.program_item_id, SUM(oi.qty) as q')->groupBy('oi.program_item_id')->pluck('q', 'program_item_id');
        return ProgramItem::where('program_id', $program->id)->orderBy('name')->get()->map(fn ($p) => [
            'id' => $p->id, 'name' => $p->name, 'sku' => $p->sku, 'barcode' => $p->barcode, 'unit' => $p->unit,
            'price' => (int) $p->price, 'stock' => (int) $p->stock, 'brought' => (int) $p->brought,
            'sold' => (int) ($sold[$p->id] ?? 0), 'is_active' => $p->is_active, 'image' => $p->image_url,
        ])->values()->all();
    }

    public function promos(Program $program): array
    {
        return ProgramPromo::with('item')->where('program_id', $program->id)->orderByDesc('is_active')->latest('id')->get()->map(fn ($r) => [
            'id'              => $r->id,
            'program_item_id' => $r->program_item_id,
            'product'         => $r->item?->name,
            'price'           => (int) ($r->item?->price ?? 0),
            'type'            => $r->type,
            'value'           => $r->value,
            'label'           => $r->value_label,
            'promo_price'     => (int) $r->applyTo((int) ($r->item?->price ?? 0)),
            'is_active'       => $r->is_active,
            'note'            => $r->note,
        ])->all();
    }

    /** Paket data lengkap untuk respon JSON kasir. */
    public function bundle(Program $program): array
    {
        return ['items' => $this->items($program), 'promos' => $this->promos($program), 'products' => $this->products($program)];
    }
}
