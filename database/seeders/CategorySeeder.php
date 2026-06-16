<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Support\Romaji;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * 匯入 MainCate.json（頂層分類）+ SubCate.json（子分類）。
 * 來源同 data/convert_to_sql.py，但額外補上 slug（由 Romaji 推算）。
 */
class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $dir = __DIR__.'/data';
        $main = json_decode(file_get_contents("$dir/MainCate.json"), true);
        $sub = json_decode(file_get_contents("$dir/SubCate.json"), true);

        $used = [];

        foreach ($main as $c) {
            $this->insert($c, null, $used);
        }

        foreach ($sub as $c) {
            $this->insert($c, $c['main_cate_id'], $used);
        }
    }

    /**
     * @param  array<string,bool>  $used
     */
    private function insert(array $c, ?string $parentId, array &$used): void
    {
        $slug = Romaji::unique(
            Romaji::slugBaseFor($c['title'], $c['desc'] ?? null, $c['_id']),
            $used
        );

        Category::forceCreate([
            'id' => $c['_id'],
            'parent_id' => $parentId,
            'title' => trim($c['title']),
            'description' => isset($c['desc']) ? trim((string) $c['desc']) : null,
            'slug' => $slug,
            'has_image' => (bool) ($c['has_image'] ?? false),
            'sort_order' => (int) ($c['sort'] ?? 0),
            'is_enabled' => (bool) ($c['enable'] ?? true),
            'created_at' => $this->toDateTime($c['create_time']),
            'updated_at' => $this->toDateTime($c['update_time']),
        ]);
    }

    private function toDateTime(int|string $value): Carbon
    {
        return is_numeric($value)
            ? Carbon::createFromTimestamp((int) $value)->utc()
            : Carbon::parse($value)->utc();
    }
}
