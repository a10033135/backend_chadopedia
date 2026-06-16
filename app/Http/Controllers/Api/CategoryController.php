<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Support\Romaji;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CategoryController extends Controller
{
    public function index(Request $request)
    {
        $query = Category::query()->orderBy('sort_order')->orderBy('title');

        if ($request->filled('parent_id')) {
            $parentId = $request->input('parent_id');
            $query->where('parent_id', $parentId === 'null' ? null : $parentId);
        }

        if ($request->has('is_enabled')) {
            $query->where('is_enabled', $request->boolean('is_enabled'));
        }

        if ($request->boolean('tree')) {
            $categories = $query->whereNull('parent_id')->with('children')->get();

            return response()->json(['data' => $categories]);
        }

        return response()->json(['data' => $query->get()]);
    }

    public function show(Category $category)
    {
        $category->load(['parent', 'children']);

        return response()->json(['data' => $category]);
    }

    public function store(Request $request)
    {
        $data = $this->validateData($request);

        if (empty($data['slug'])) {
            $data['slug'] = Romaji::slugBaseFor($data['title'], $data['description'] ?? null, (string) Str::random(8));
        }
        $data['slug'] = $this->uniqueSlug($data['slug']);

        $category = Category::create($data);

        return response()->json(['data' => $category], 201);
    }

    public function update(Request $request, Category $category)
    {
        $data = $this->validateData($request, $category);

        if (array_key_exists('slug', $data) && $data['slug'] === '') {
            unset($data['slug']);
        }

        $category->update($data);

        return response()->json(['data' => $category]);
    }

    public function destroy(Category $category)
    {
        if ($category->children()->exists()) {
            return response()->json([
                'message' => '此分類仍有子分類，請先刪除或移動子分類後再試。',
            ], 422);
        }

        $category->delete();

        return response()->json(null, 204);
    }

    /**
     * @return array<string,mixed>
     */
    private function validateData(Request $request, ?Category $category = null): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string'],
            'slug' => ['nullable', 'string', 'max:160', 'alpha_dash', Rule::unique('categories', 'slug')->ignore($category?->id)],
            'parent_id' => [
                'nullable', 'string', 'max:20',
                Rule::exists('categories', 'id'),
                Rule::notIn([$category?->id]),
            ],
            'meta_title' => ['nullable', 'string', 'max:160'],
            'meta_description' => ['nullable', 'string', 'max:255'],
            'has_image' => ['boolean'],
            'sort_order' => ['integer'],
            'is_enabled' => ['boolean'],
        ]);
    }

    private function uniqueSlug(string $base): string
    {
        $slug = $base !== '' ? $base : 'category';
        $i = 2;
        while (Category::where('slug', $slug)->exists()) {
            $slug = "{$base}-{$i}";
            $i++;
        }

        return $slug;
    }
}
