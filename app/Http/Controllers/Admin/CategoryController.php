<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\CategoryRequest;
use App\Models\Category;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class CategoryController
{
    public function index(): Response
    {
        return Inertia::render('admin/categories/index', [
            'categories' => Category::query()->withCount('products')->orderBy('name')->get(),
        ]);
    }

    public function store(CategoryRequest $request): RedirectResponse
    {
        return $this->save($request, new Category);
    }

    public function update(CategoryRequest $request, Category $category): RedirectResponse
    {
        return $this->save($request, $category);
    }

    public function destroy(Category $category): RedirectResponse
    {
        DB::transaction(function () use ($category): void {
            $current = Category::query()->lockForUpdate()->findOrFail($category->id);

            if ($current->products()->exists()) {
                throw ValidationException::withMessages(['category' => 'Reasigna los productos de esta categoría antes de eliminarla.']);
            }

            $current->delete();
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Categoría eliminada.']);

        return to_route('admin.categories.index');
    }

    private function save(CategoryRequest $request, Category $category): RedirectResponse
    {
        try {
            $category->fill($request->validated())->save();
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['name' => 'Ya existe una categoría con ese nombre.']);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Categoría guardada.']);

        return to_route('admin.categories.index');
    }
}
