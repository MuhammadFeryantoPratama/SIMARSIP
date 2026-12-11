<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CategoryController extends Controller
{
    public function index(): View
    {
        return view('admin.categories', ['categories' => Category::withCount('archives')->orderBy('name')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        Category::create($this->validatedName($request));

        return back()->with('success', 'Kategori berhasil ditambahkan.');
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $category->update($this->validatedName($request, $category));

        return back()->with('success', 'Kategori berhasil diperbarui.');
    }

    public function destroy(Category $category): RedirectResponse
    {
        if ($category->archives()->exists()) {
            return back()->with('error', 'Kategori masih digunakan oleh arsip.');
        }
        $category->delete();

        return back()->with('success', 'Kategori berhasil dihapus.');
    }

    /** @return array{name: string} */
    private function validatedName(Request $request, ?Category $category = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('categories')->ignore($category?->id)],
        ], ['name.unique' => 'Nama kategori sudah tersedia.', 'name.required' => 'Nama kategori wajib diisi.']);
    }
}
