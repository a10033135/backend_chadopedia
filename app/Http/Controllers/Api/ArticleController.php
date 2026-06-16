<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Support\Romaji;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ArticleController extends Controller
{
    public function index(Request $request)
    {
        $query = Article::query();

        if ($request->filled('kind')) {
            $query->where('kind', $request->input('kind'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('visibility')) {
            $query->where('visibility', $request->input('visibility'));
        }

        if ($request->filled('search')) {
            $query->where('title', 'like', '%'.$request->input('search').'%');
        }

        $perPage = (int) $request->input('per_page', 20);
        $perPage = $perPage > 0 && $perPage <= 100 ? $perPage : 20;

        return response()->json($query->orderByDesc('updated_at')->paginate($perPage));
    }

    public function show(Article $article)
    {
        $article->load('contents');

        return response()->json(['data' => $article]);
    }

    public function store(Request $request)
    {
        $data = $this->validateData($request);
        $contentIds = $data['content_ids'] ?? null;
        unset($data['content_ids']);

        if (empty($data['slug'])) {
            $base = Str::slug($data['title']);
            if ($base === '') {
                $base = Romaji::slugBaseFor($data['title'], null, (string) Str::random(8));
            }
            $data['slug'] = $base;
        }
        $data['slug'] = $this->uniqueSlug($data['slug']);

        $this->applyPublishedAt($data);

        $article = Article::create($data);

        if ($contentIds !== null) {
            $this->syncContents($article, $contentIds);
        }

        $article->load('contents');

        return response()->json(['data' => $article], 201);
    }

    public function update(Request $request, Article $article)
    {
        $data = $this->validateData($request, $article);
        $contentIds = $data['content_ids'] ?? null;
        unset($data['content_ids']);

        if (array_key_exists('slug', $data) && $data['slug'] === '') {
            unset($data['slug']);
        }

        $this->applyPublishedAt($data, $article);

        $article->update($data);

        if ($contentIds !== null) {
            $this->syncContents($article, $contentIds);
        }

        $article->load('contents');

        return response()->json(['data' => $article]);
    }

    public function destroy(Article $article)
    {
        $article->delete();

        return response()->json(null, 204);
    }

    /**
     * @param  array<int,string>  $contentIds
     */
    private function syncContents(Article $article, array $contentIds): void
    {
        $sync = [];
        foreach (array_values($contentIds) as $index => $contentId) {
            $sync[$contentId] = ['sort_order' => $index];
        }
        $article->contents()->sync($sync);
    }

    /**
     * @param  array<string,mixed>  $data
     */
    private function applyPublishedAt(array &$data, ?Article $article = null): void
    {
        $status = $data['status'] ?? $article?->status;
        $providesPublishedAt = array_key_exists('published_at', $data) && $data['published_at'] !== null;
        $alreadyHas = $article?->published_at !== null;

        if ($status === 'published' && ! $providesPublishedAt && ! $alreadyHas) {
            $data['published_at'] = now();
        }
    }

    /**
     * @return array<string,mixed>
     */
    private function validateData(Request $request, ?Article $article = null): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'slug' => ['nullable', 'string', 'max:180', 'alpha_dash', Rule::unique('articles', 'slug')->ignore($article?->id)],
            'excerpt' => ['nullable', 'string'],
            'body' => ['nullable', 'string'],
            'kind' => ['in:pillar,lesson'],
            'visibility' => ['in:public,subscriber'],
            'meta_title' => ['nullable', 'string', 'max:160'],
            'meta_description' => ['nullable', 'string', 'max:255'],
            'is_indexable' => ['boolean'],
            'canonical_url' => ['nullable', 'string', 'max:255'],
            'reading_time' => ['nullable', 'integer', 'min:0'],
            'author' => ['nullable', 'string', 'max:100'],
            'status' => ['in:draft,published'],
            'published_at' => ['nullable', 'date'],
            'content_ids' => ['array'],
            'content_ids.*' => ['string', Rule::exists('contents', 'id')],
        ]);
    }

    private function uniqueSlug(string $base): string
    {
        $slug = $base !== '' ? $base : 'article';
        $i = 2;
        while (Article::where('slug', $slug)->exists()) {
            $slug = "{$base}-{$i}";
            $i++;
        }

        return $slug;
    }
}
