<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(): View
    {
        return view('categories.index', [
            'categories' => Category::withCount('products')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validateWithBag('category', [
            'name' => ['required', 'string', 'max:40', 'unique:categories,name'],
        ], [], ['name' => 'nama kategori']);

        $category = Category::create($data);
        ActivityLog::record('CATEGORY_CREATE', $category->name);

        return back()->with('success', "Kategori \"{$category->name}\" ditambahkan.");
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $data = $request->validateWithBag('category', [
            'name' => ['required', 'string', 'max:40', Rule::unique('categories', 'name')->ignore($category->id)],
        ], [], ['name' => 'nama kategori']);

        $category->update($data);
        ActivityLog::record('CATEGORY_UPDATE', $category->name);

        return back()->with('success', 'Kategori diperbarui.');
    }

    public function destroy(Category $category): RedirectResponse
    {
        $name = $category->name;
        $category->delete(); // produk di kategori ini menjadi "tanpa kategori"
        ActivityLog::record('CATEGORY_DELETE', $name);

        return back()->with('success', "Kategori \"{$name}\" dihapus.");
    }
}
