<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Content;
use App\Support\Romaji;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ContentController extends Controller
{
    public function index(Request $request)
    {
        $query = Content::query()->with('categories');

        if ($request->filled('category_id')) {
            $categoryId = $request->input('category_id');
            $query->whereHas('categories', fn ($q) => $q->where('categories.id', $categoryId));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->has('is_enabled')) {
            $query->where('is_enabled', $request->boolean('is_enabled'));
        }

        if ($request->filled('search')) {
            $term = '%'.$request->input('search').'%';
            $query->where(function ($q) use ($term) {
                $q->where('title', 'like', $term)
                    ->orWhere('description', 'like', $term)
                    ->orWhere('reading_kana', 'like', $term)
                    ->orWhere('reading_romaji', 'like', $term);
            });
        }

        $perPage = (int) $request->input('per_page', 20);
        $perPage = $perPage > 0 && $perPage <= 100 ? $perPage : 20;

        return response()->json($query->orderBy('title')->paginate($perPage));
    }

    public function show(Content $content)
    {
        $content->load('categories');

        return response()->json(['data' => $content]);
    }

    public function store(Request $request)
    {
        $data = $this->validateData($request);
        $categoryIds = $data['category_ids'] ?? null;
        unset($data['category_ids']);

        if (empty($data['slug'])) {
            $kana = $data['reading_kana'] ?? Romaji::extractReading($data['title'], $data['description'] ?? null);
            $romaji = $data['reading_romaji'] ?? ($kana !== null ? Romaji::kanaToRomaji($kana) : null);
            $base = $romaji !== null ? Romaji::slugify($romaji) : '';
            $data['slug'] = $base !== '' ? $base : (string) Str::random(8);
            $data['reading_kana'] ??= $kana;
            $data['reading_romaji'] ??= $romaji;
        }
        $data['slug'] = $this->uniqueSlug($data['slug']);

        $this->applyPublishedAt($data);

        $content = Content::create($data);

        if ($categoryIds !== null) {
            $content->categories()->sync($categoryIds);
        }

        $content->load('categories');

        return response()->json(['data' => $content], 201);
    }

    public function update(Request $request, Content $content)
    {
        $data = $this->validateData($request, $content);
        $categoryIds = $data['category_ids'] ?? null;
        unset($data['category_ids']);

        if (array_key_exists('slug', $data) && $data['slug'] === '') {
            unset($data['slug']);
        }

        $this->applyPublishedAt($data, $content);

        $content->update($data);

        if ($categoryIds !== null) {
            $content->categories()->sync($categoryIds);
        }

        $content->load('categories');

        return response()->json(['data' => $content]);
    }

    public function destroy(Content $content)
    {
        $content->delete();

        return response()->json(null, 204);
    }

    /**
     * @return array<string,mixed>
     */
    private function validateData(Request $request, ?Content $content = null): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string'],
            'slug' => ['nullable', 'string', 'max:160', 'alpha_dash', Rule::unique('contents', 'slug')->ignore($content?->id)],
            'reading_kana' => ['nullable', 'string', 'max:100'],
            'reading_romaji' => ['nullable', 'string', 'max:160'],
            'meta_title' => ['nullable', 'string', 'max:160'],
            'meta_description' => ['nullable', 'string', 'max:255'],
            'is_indexable' => ['boolean'],
            'canonical_url' => ['nullable', 'string', 'max:255'],
            'status' => ['in:draft,published'],
            'published_at' => ['nullable', 'date'],
            'has_image' => ['boolean'],
            'is_enabled' => ['boolean'],
            'category_ids' => ['array'],
            'category_ids.*' => ['string', Rule::exists('categories', 'id')],
        ]);
    }

    /**
     * @param  array<string,mixed>  $data
     */
    private function applyPublishedAt(array &$data, ?Content $content = null): void
    {
        $status = $data['status'] ?? $content?->status;
        $providesPublishedAt = array_key_exists('published_at', $data) && $data['published_at'] !== null;
        $alreadyHas = $content?->published_at !== null;

        if ($status === 'published' && ! $providesPublishedAt && ! $alreadyHas) {
            $data['published_at'] = now();
        }
    }

    private function uniqueSlug(string $base): string
    {
        $slug = $base !== '' ? $base : 'content';
        $i = 2;
        while (Content::where('slug', $slug)->exists()) {
            $slug = "{$base}-{$i}";
            $i++;
        }

        return $slug;
    }
}
