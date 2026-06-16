<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Content;
use App\Support\Romaji;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * 匯入 ChadoContent.json -> contents + content_categories。
 * slug / reading_kana / reading_romaji 由 Romaji 自動產生（待人工抽查，見 ARCHITECTURE.md 風險5）。
 */
class ContentSeeder extends Seeder
{
    public function run(): void
    {
        $dir = __DIR__.'/data';
        $contents = json_decode(file_get_contents("$dir/ChadoContent.json"), true);

        $validCategoryIds = Category::pluck('id')->flip()->all();

        $used = [];
        $pivotRows = [];

        foreach ($contents as $c) {
            $kana = Romaji::extractReading($c['title'], $c['desc'] ?? null);
            $romaji = $kana !== null ? Romaji::kanaToRomaji($kana) : null;
            $base = $romaji !== null ? Romaji::slugify($romaji) : '';
            $slug = Romaji::unique($base !== '' ? $base : Romaji::slugify($c['_id']), $used);

            $createdAt = $this->toDateTime($c['create_time']);

            Content::forceCreate([
                'id' => $c['_id'],
                'title' => trim($c['title']),
                'description' => isset($c['desc']) ? trim((string) $c['desc']) : null,
                'slug' => $slug,
                'reading_kana' => $kana,
                'reading_romaji' => $romaji,
                'is_indexable' => true,
                'status' => 'published',
                'published_at' => $createdAt,
                'has_image' => (bool) ($c['has_image'] ?? false),
                'is_enabled' => (bool) ($c['enable'] ?? true),
                'created_at' => $createdAt,
                'updated_at' => $this->toDateTime($c['update_time']),
            ]);

            $seen = [];
            foreach (array_merge($c['main_categories'] ?? [], $c['sub_categories'] ?? []) as $cid) {
                if (isset($validCategoryIds[$cid]) && ! isset($seen[$cid])) {
                    $seen[$cid] = true;
                    $pivotRows[] = ['content_id' => $c['_id'], 'category_id' => $cid];
                }
            }
        }

        foreach (array_chunk($pivotRows, 500) as $chunk) {
            DB::table('content_categories')->insert($chunk);
        }
    }

    private function toDateTime(int|string $value): Carbon
    {
        return is_numeric($value)
            ? Carbon::createFromTimestamp((int) $value)->utc()
            : Carbon::parse($value)->utc();
    }
}
