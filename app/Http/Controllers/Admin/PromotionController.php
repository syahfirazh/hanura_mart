<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Promotion;
use App\Support\Audit;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PromotionController extends Controller
{
    public function index(Request $request)
    {
        $query = Promotion::withCount('products')->latest('id');

        if (in_array($request->query('audience'), ['general', 'pac'], true)) {
            $query->where('audience', $request->query('audience'));
        }

        $promos = $query->paginate(10)->withQueryString();

        return view('admin.promos.index', compact('promos'));
    }

    public function create(Request $request)
    {
        $audience = $request->query('audience') === 'pac' ? 'pac' : 'general';

        return view('admin.promos.form', [
            'promo'    => new Promotion(['type' => 'percent', 'audience' => $audience, 'is_active' => true]),
            'products' => Product::with('category')->orderBy('name')->get(),
            'selected' => [],
        ]);
    }

    public function store(Request $request)
    {
        [$data, $ids] = $this->validated($request);
        $promo = Promotion::create($data);
        $promo->products()->sync($ids);
        Audit::record('PROMO_CREATE', "Promo {$promo->name} ({$promo->audience_label}) dibuat.", 'promotion', $promo->id);

        return redirect()->route('admin.promos.index')->with('success', 'Promo berhasil dibuat.');
    }

    public function edit(Promotion $promotion)
    {
        return view('admin.promos.form', [
            'promo'    => $promotion,
            'products' => Product::with('category')->orderBy('name')->get(),
            'selected' => $promotion->products()->pluck('products.id')->all(),
        ]);
    }

    public function update(Request $request, Promotion $promotion)
    {
        [$data, $ids] = $this->validated($request);
        $promotion->update($data);
        $promotion->products()->sync($ids);
        Audit::record('PROMO_UPDATE', "Promo {$promotion->name} ({$promotion->audience_label}) diperbarui.", 'promotion', $promotion->id);

        return redirect()->route('admin.promos.index')->with('success', 'Promo berhasil diperbarui.');
    }

    public function destroy(Promotion $promotion)
    {
        $name = $promotion->name;
        $promotion->delete();
        Audit::record('PROMO_DELETE', "Promo {$name} dihapus.", 'promotion', null);

        return back()->with('success', 'Promo berhasil dihapus.');
    }

    protected function validated(Request $request): array
    {
        $v = $request->validate([
            'name'          => ['required', 'string', 'max:120'],
            'audience'      => ['required', Rule::in(['general', 'pac'])],
            'description'   => ['nullable', 'string', 'max:500'],
            'type'          => ['required', Rule::in(['percent', 'nominal'])],
            'value'         => ['required', 'integer', 'min:1', 'max:2000000000'],
            'starts_at'     => ['nullable', 'date'],
            'ends_at'       => ['nullable', 'date', 'after_or_equal:starts_at'],
            'product_ids'   => ['required', 'array', 'min:1'],
            'product_ids.*' => ['integer', 'exists:products,id'],
        ], [
            'product_ids.required' => 'Pilih minimal satu produk yang mendapat promo.',
            'product_ids.min'      => 'Pilih minimal satu produk yang mendapat promo.',
        ]);

        if ($v['type'] === 'percent' && $v['value'] > 100) {
            back()->withInput()->withErrors(['value' => 'Diskon persen maksimal 100.'])->throwResponse();
        }

        $data = [
            'name'        => $v['name'],
            'audience'    => $v['audience'],
            'description' => $v['description'] ?? null,
            'type'        => $v['type'],
            'value'       => $v['value'],
            'starts_at'   => !empty($v['starts_at']) ? Carbon::parse($v['starts_at'])->startOfDay() : null,
            'ends_at'     => !empty($v['ends_at']) ? Carbon::parse($v['ends_at'])->endOfDay() : null,
            'usage_limit' => $v['usage_limit'] ?? null,
            'is_active'   => $request->boolean('is_active'),
        ];

        return [$data, array_map('intval', $v['product_ids'])];
    }
}