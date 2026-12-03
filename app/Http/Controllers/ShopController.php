<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\Promotion;
use App\Support\Fmt;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

class ShopController extends Controller
{
    protected function audience(): string
    {
        return Fmt::bulk() ? 'pac' : 'general';
    }

    protected function baseCatalogQuery()
    {
        return $this->audience() === 'pac'
            ? Product::forPac()->with(['category', 'promotions'])
            : Product::online()->with(['category', 'promotions']);
    }

    public function home()
    {
        $audience = $this->audience();
        $with = ['category', 'promotions'];

        $categories = Category::withCount([
            'products as active_products_count' => function ($q) use ($audience) {
                $q->where('is_active', true);
                if ($audience === 'pac') {
                    $q->where('sell_pac', true);
                } else {
                    $q->where('sell_online', true)->where('sell_pac', false);
                }
            },
        ])->orderBy('name')->get();

        $bestSellers = $this->baseCatalogQuery()
            ->withSum(['orderItems as sold_qty' => fn ($q) => $q->whereHas('order', fn ($o) => $o->where('payment_status', 'paid'))], 'qty')
            ->orderByDesc('sold_qty')->orderByDesc('id')
            ->take(4)->get();

        $promoProducts = $this->baseCatalogQuery()->get()
            ->filter(fn ($p) => $p->hasDiscountFor($audience))
            ->take(4)->values();

        $newest = $this->baseCatalogQuery()->latest('id')->take(8)->get();

        $promos = Promotion::running()->forAudience($audience)
            ->withCount('products')->latest('id')->take(3)->get();

        $stats = [
            'products'   => $this->baseCatalogQuery()->count(),
            'categories' => $categories->count(),
        ];

        return view('shop.home', compact('categories', 'bestSellers', 'newest', 'promos', 'stats', 'promoProducts'));
    }

    public function catalog(Request $request)
    {
        $audience = $this->audience();
        $q        = trim((string) $request->query('q', ''));
        $cat      = $request->query('category');
        $sort     = $request->query('sort', 'newest');
        $promo    = $request->boolean('promo');

        $query = $this->baseCatalogQuery();

        if ($q !== '') {
            $query->where(function ($w) use ($q) {
                $w->where('name', 'like', "%{$q}%")
                  ->orWhere('description', 'like', "%{$q}%")
                  ->orWhere('sku', 'like', "%{$q}%");
            });
        }
        if ($cat) {
            $query->whereHas('category', fn ($c) => $c->where('slug', $cat));
        }
        if ($promo) {
            $query->where(function ($w) use ($audience) {
                $w->where(fn ($x) => $x->whereNotNull('discount_price')->whereColumn('discount_price', '<', 'price'))
                  ->orWhereHas('promotions', fn ($p) => $p->running()->forAudience($audience));
            });
        }

        $all = $query->get();
        $all = match ($sort) {
            'cheapest' => $all->sortBy(fn ($p) => $p->finalPriceFor($audience)),
            'priciest' => $all->sortByDesc(fn ($p) => $p->finalPriceFor($audience)),
            'name'     => $all->sortBy(fn ($p) => mb_strtolower($p->name)),
            default    => $all->sortByDesc('id'),
        };

        $perPage = 12;
        $page = max(1, (int) $request->query('page', 1));
        $products = new LengthAwarePaginator(
            $all->forPage($page, $perPage)->values(),
            $all->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        $categories = Category::orderBy('name')->get();

        return view('shop.catalog', compact('products', 'categories', 'q', 'cat', 'sort', 'promo', 'audience'));
    }

    public function show(string $slug)
    {
        $product = $this->baseCatalogQuery()->where('slug', $slug)->firstOrFail();

        $related = $this->baseCatalogQuery()
            ->where('category_id', $product->category_id)
            ->where('id', '!=', $product->id)
            ->inRandomOrder()->take(4)->get();

        return view('shop.show', compact('product', 'related'));
    }

    public function promo()
    {
        return redirect()->route('shop.index', ['promo' => 1]);
    }

    public function about()
    {
        return view('shop.about');
    }

    public function contact()
    {
        return view('shop.contact');
    }
}