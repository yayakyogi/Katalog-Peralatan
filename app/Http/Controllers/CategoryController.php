<?php

namespace App\Http\Controllers;

use App\Http\Requests\CategoryRequest;
use App\Models\Category;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class CategoryController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('can:viewAny,'.Category::class, only: ['index']),
            new Middleware('can:create,'.Category::class, only: ['create', 'store']),
            new Middleware('can:update,category', only: ['edit', 'update']),
            new Middleware('can:delete,category', only: ['destroy']),
        ];
    }

    public function index(): View
    {
        return view('categories.index', [
            'categories' => Category::query()
                ->withCount('equipment')
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function create(): View
    {
        return view('categories.create');
    }

    public function store(CategoryRequest $request): RedirectResponse
    {
        try {
            $category = Category::create($request->validated());
        } catch (UniqueConstraintViolationException) {
            return back()
                ->withInput()
                ->withErrors(['name' => CategoryRequest::DUPLICATE_NAME_MESSAGE]);
        }

        return to_route('categories.index')
            ->with('success', "Kategori \"{$category->name}\" berhasil ditambahkan.");
    }

    public function edit(Category $category): View
    {
        return view('categories.edit', [
            'category' => $category,
        ]);
    }

    public function update(CategoryRequest $request, Category $category): RedirectResponse
    {
        try {
            $category->update($request->validated());
        } catch (UniqueConstraintViolationException) {
            return back()
                ->withInput()
                ->withErrors(['name' => CategoryRequest::DUPLICATE_NAME_MESSAGE]);
        }

        return to_route('categories.index')
            ->with('success', "Kategori \"{$category->name}\" berhasil diperbarui.");
    }

    public function destroy(Category $category): RedirectResponse
    {
        if ($category->equipment()->exists()) {
            return to_route('categories.index')
                ->with('error', 'Kategori tidak dapat dihapus karena masih digunakan oleh peralatan.');
        }

        try {
            $category->delete();
        } catch (QueryException $exception) {
            if ($category->equipment()->exists()) {
                return to_route('categories.index')
                    ->with('error', 'Kategori tidak dapat dihapus karena masih digunakan oleh peralatan.');
            }

            Log::error('Gagal menghapus kategori', [
                'id' => $category->id,
                'exception' => $exception,
            ]);

            return to_route('categories.index')
                ->with('error', 'Kategori gagal dihapus. Silakan coba lagi.');
        }

        return to_route('categories.index')
            ->with('success', "Kategori \"{$category->name}\" berhasil dihapus.");
    }
}
