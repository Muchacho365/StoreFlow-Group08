<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(): View
    {
        $categories = Category::query()
            ->orderBy('name')
            ->paginate(15);

        return view('categories.index', compact('categories'));
    }

    public function create(): View
    {
        return view('categories.form', ['category' => null]);
    }

    public function store(Request $request): RedirectResponse
    {
        $businessId = $this->businessId($request);
        $validated = $request->validate($this->rules($businessId));

        Category::create([
            'name' => $validated['name'],
            'slug' => $this->uniqueSlug($validated['name']),
            'description' => $validated['description'] ?? null,
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()->route('categories.index')
            ->with('success', 'Category created successfully.');
    }

    public function edit(int $category): View
    {
        return view('categories.form', [
            'category' => Category::query()->findOrFail($category),
        ]);
    }

    public function update(Request $request, int $category): RedirectResponse
    {
        $record = Category::query()->findOrFail($category);
        $validated = $request->validate($this->rules($this->businessId($request), $record->id));

        $record->fill([
            'name' => $validated['name'],
            'slug' => $this->uniqueSlug($validated['name'], $record->id),
            'description' => $validated['description'] ?? null,
            'is_active' => $request->boolean('is_active'),
        ]);
        $record->save();

        return redirect()->route('categories.index')
            ->with('success', 'Category updated successfully.');
    }

    public function destroy(int $category): RedirectResponse
    {
        $record = Category::query()->findOrFail($category);
        $record->delete();

        return redirect()->route('categories.index')
            ->with('success', 'Category deleted successfully.');
    }

    private function businessId(Request $request): int
    {
        $businessId = $request->user()?->business_id;

        abort_unless($businessId, 403);

        return (int) $businessId;
    }

    private function rules(int $businessId, ?int $ignoreId = null): array
    {
        $uniqueName = Rule::unique('categories', 'name')
            ->where(fn (QueryBuilder $query) => $query->where('business_id', $businessId));

        if ($ignoreId !== null) {
            $uniqueName->ignore($ignoreId);
        }

        return [
            'name' => ['required', 'string', 'max:255', $uniqueName],
            'description' => ['nullable', 'string', 'max:2000'],
        ];
    }

    private function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $baseSlug = Str::slug($name) ?: 'category';
        $slug = $baseSlug;
        $suffix = 2;

        while (Category::query()
            ->where('slug', $slug)
            ->when($ignoreId !== null, fn (Builder $query) => $query->whereKeyNot($ignoreId))
            ->exists()) {
            $slug = $baseSlug.'-'.$suffix;
            $suffix++;
        }

        return $slug;
    }
}
