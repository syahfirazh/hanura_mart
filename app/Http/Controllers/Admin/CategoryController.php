<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CategoryController extends Controller
{
    public const ICONS = [
        'fa-seedling' => 'Tunas', 'fa-leaf' => 'Daun', 'fa-flask' => 'Kimia', 'fa-droplet' => 'Cair',
        'fa-bacteria' => 'Hayati', 'fa-mountain' => 'Tanah', 'fa-wheat-awn' => 'Padi', 'fa-tractor' => 'Traktor',
    ];

    public function index()
    {
        return view('admin.categories', [
            'categories' => Category::withCount('products')->orderBy('name')->get(),
            'icons'      => self::ICONS,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'        => ['required', 'string', 'max:100', 'unique:categories,name'],
            'icon'        => ['required', Rule::in(array_keys(self::ICONS))],
            'description' => ['nullable', 'string', 'max:300'],
        ]);

        $cat = Category::create($data + ['slug' => $this->uniqueSlug($data['name'])]);
        Audit::record('CATEGORY_CREATE', "Kategori {$cat->name} dibuat.", 'category', $cat->id);

        return back()->with('success', 'Kategori berhasil ditambahkan.');
    }

    public function update(Request $request, Category $category)
    {
        $data = $request->validate([
            'name'        => ['required', 'string', 'max:100', Rule::unique('categories', 'name')->ignore($category->id)],
            'icon'        => ['required', Rule::in(array_keys(self::ICONS))],
            'description' => ['nullable', 'string', 'max:300'],
        ]);

        $category->update($data);
        Audit::record('CATEGORY_UPDATE', "Kategori {$category->name} diperbarui.", 'category', $category->id);

        return back()->with('success', 'Kategori berhasil diperbarui.');
    }

    public function destroy(Category $category)
    {
        if ($category->products()->exists()) {
            return back()->with('error', 'Kategori masih memiliki produk. Pindahkan atau hapus produknya terlebih dahulu.');
        }

        $name = $category->name;
        $category->delete();
        Audit::record('CATEGORY_DELETE', "Kategori {$name} dihapus.");

        return back()->with('success', 'Kategori berhasil dihapus.');
    }

    protected function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'kategori';
        $slug = $base;
        $i = 2;
        while (Category::where('slug', $slug)->exists()) {
            $slug = $base . '-' . $i++;
        }

        return $slug;
    }
}
