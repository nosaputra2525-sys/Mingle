<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Services\CategoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function __construct(private CategoryService $categories) {}

    public function index(): View
    {
        return view('admin.categories', ['categories' => Category::query()->withCount('services')->orderBy('sort_order')->orderBy('name')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->categories->create($request->user(), $request->only(['name', 'description', 'sort_order']));

        return back()->with('status', 'Kategori ditambahkan.');
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $this->categories->update(Category::findOrFail($id), $request->user(), $request->only(['name', 'description', 'sort_order']));

        return back()->with('status', 'Kategori diperbarui.');
    }

    public function toggle(Request $request, int $id): RedirectResponse
    {
        $this->categories->toggle(Category::findOrFail($id), $request->user());

        return back()->with('status', 'Status kategori diperbarui.');
    }
}
