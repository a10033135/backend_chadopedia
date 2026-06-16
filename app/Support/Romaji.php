<?php

namespace App\Support;

/**
 * 假名 -> 羅馬拼音（修正版 Hepburn，簡化版）的小工具。
 *
 * 用於從詞條/分類的 title・description 推測 reading_kana，並轉成可作為
 * slug 基底的 reading_romaji。轉換結果僅供初版 slug 使用，335 條上線前
 * 仍需人工抽查（見 data/ARCHITECTURE.md 已知風險 5）。
 */
class Romaji
{
    /** @var array<string,string> 拗音（きゃ/しゃ...）兩字一組，需先於單字表比對 */
    private const DIGRAPHS = [
        'きゃ' => 'kya', 'きゅ' => 'kyu', 'きょ' => 'kyo',
        'しゃ' => 'sha', 'しゅ' => 'shu', 'しょ' => 'sho',
        'ちゃ' => 'cha', 'ちゅ' => 'chu', 'ちょ' => 'cho',
        'にゃ' => 'nya', 'にゅ' => 'nyu', 'にょ' => 'nyo',
        'ひゃ' => 'hya', 'ひゅ' => 'hyu', 'ひょ' => 'hyo',
        'みゃ' => 'mya', 'みゅ' => 'myu', 'みょ' => 'myo',
        'りゃ' => 'rya', 'りゅ' => 'ryu', 'りょ' => 'ryo',
        'ぎゃ' => 'gya', 'ぎゅ' => 'gyu', 'ぎょ' => 'gyo',
        'じゃ' => 'ja', 'じゅ' => 'ju', 'じょ' => 'jo',
        'びゃ' => 'bya', 'びゅ' => 'byu', 'びょ' => 'byo',
        'ぴゃ' => 'pya', 'ぴゅ' => 'pyu', 'ぴょ' => 'pyo',
        'ぢゃ' => 'ja', 'ぢゅ' => 'ju', 'ぢょ' => 'jo',
    ];

    /** @var array<string,string> 五十音、濁音・半濁音、小字單字表 */
    private const SINGLES = [
        'あ' => 'a', 'い' => 'i', 'う' => 'u', 'え' => 'e', 'お' => 'o',
        'か' => 'ka', 'き' => 'ki', 'く' => 'ku', 'け' => 'ke', 'こ' => 'ko',
        'さ' => 'sa', 'し' => 'shi', 'す' => 'su', 'せ' => 'se', 'そ' => 'so',
        'た' => 'ta', 'ち' => 'chi', 'つ' => 'tsu', 'て' => 'te', 'と' => 'to',
        'な' => 'na', 'に' => 'ni', 'ぬ' => 'nu', 'ね' => 'ne', 'の' => 'no',
        'は' => 'ha', 'ひ' => 'hi', 'ふ' => 'fu', 'へ' => 'he', 'ほ' => 'ho',
        'ま' => 'ma', 'み' => 'mi', 'む' => 'mu', 'め' => 'me', 'も' => 'mo',
        'や' => 'ya', 'ゆ' => 'yu', 'よ' => 'yo',
        'ら' => 'ra', 'り' => 'ri', 'る' => 'ru', 'れ' => 're', 'ろ' => 'ro',
        'わ' => 'wa', 'ゐ' => 'i', 'ゑ' => 'e', 'を' => 'o', 'ん' => 'n',
        'が' => 'ga', 'ぎ' => 'gi', 'ぐ' => 'gu', 'げ' => 'ge', 'ご' => 'go',
        'ざ' => 'za', 'じ' => 'ji', 'ず' => 'zu', 'ぜ' => 'ze', 'ぞ' => 'zo',
        'だ' => 'da', 'ぢ' => 'ji', 'づ' => 'zu', 'で' => 'de', 'ど' => 'do',
        'ば' => 'ba', 'び' => 'bi', 'ぶ' => 'bu', 'べ' => 'be', 'ぼ' => 'bo',
        'ぱ' => 'pa', 'ぴ' => 'pi', 'ぷ' => 'pu', 'ぺ' => 'pe', 'ぽ' => 'po',
        'ゔ' => 'vu',
        'ぁ' => 'a', 'ぃ' => 'i', 'ぅ' => 'u', 'ぇ' => 'e', 'ぉ' => 'o',
        'ゃ' => 'ya', 'ゅ' => 'yu', 'ょ' => 'yo',
    ];

    private const VOWELS = ['a', 'i', 'u', 'e', 'o'];

    /**
     * 從 title（必要時加上 description）猜測假名讀音。
     * 優先順序：括號內純假名 → 全字串純假名 → 全文中最長的平假名連續片段。
     */
    public static function extractReading(string $title, ?string $description = null): ?string
    {
        $title = trim($title);
        $description = $description !== null ? trim($description) : null;
        $texts = array_filter([$title, $description], fn ($t) => $t !== null && $t !== '');

        $kanaCharClass = '\x{3040}-\x{30FF}ー・';

        // 1. 括號（全形或半形）內為「純假名」（容許 / ・ 空白 分隔多個讀音）
        foreach ($texts as $text) {
            if (preg_match_all('/[（(]([^（）()]+)[）)]/u', $text, $matches)) {
                foreach ($matches[1] as $candidate) {
                    $clean = trim($candidate);
                    if ($clean !== '' && preg_match("/^[{$kanaCharClass}\\/\\s]+$/u", $clean)) {
                        $first = preg_split('/[\/・\s]+/u', $clean)[0] ?? '';
                        if ($first !== '') {
                            return $first;
                        }
                    }
                }
            }
        }

        // 2. 整段文字本身就是純假名
        foreach ($texts as $text) {
            if (preg_match("/^[{$kanaCharClass}\\/\\s]+$/u", $text)) {
                $first = preg_split('/[\/・\s]+/u', $text)[0] ?? '';
                if ($first !== '') {
                    return $first;
                }
            }
        }

        // 3. 最後手段：取文字中最長的平假名連續片段
        $best = '';
        foreach ($texts as $text) {
            if (preg_match_all('/[\x{3041}-\x{3096}ー]{2,}/u', $text, $matches)) {
                foreach ($matches[0] as $run) {
                    if (mb_strlen($run) > mb_strlen($best)) {
                        $best = $run;
                    }
                }
            }
        }

        return $best !== '' ? $best : null;
    }

    /**
     * 假名（平假名/片假名混合皆可）轉羅馬拼音（修正版 Hepburn 簡化）。
     */
    public static function kanaToRomaji(string $kana): string
    {
        $kana = self::katakanaToHiragana($kana);
        $chars = mb_str_split($kana);
        $count = count($chars);
        $out = '';

        for ($i = 0; $i < $count; $i++) {
            $char = $chars[$i];

            // 促音「っ」：下一個音節的子音重複一次
            if ($char === 'っ') {
                $nextRomaji = null;
                if ($i + 1 < $count) {
                    $pair = $chars[$i + 1].($chars[$i + 2] ?? '');
                    $nextRomaji = self::DIGRAPHS[$pair] ?? self::SINGLES[$chars[$i + 1]] ?? null;
                }
                if ($nextRomaji) {
                    $out .= $nextRomaji[0] === 'c' ? 't' : $nextRomaji[0];
                }

                continue;
            }

            // 長音記號「ー」：重複前一個母音
            if ($char === 'ー') {
                for ($j = mb_strlen($out) - 1; $j >= 0; $j--) {
                    $c = mb_substr($out, $j, 1);
                    if (in_array($c, self::VOWELS, true)) {
                        $out .= $c;
                        break;
                    }
                }

                continue;
            }

            // 拗音（きゃ/しゃ...）
            if ($i + 1 < $count) {
                $pair = $char.$chars[$i + 1];
                if (isset(self::DIGRAPHS[$pair])) {
                    $out .= self::DIGRAPHS[$pair];
                    $i++;

                    continue;
                }
            }

            $out .= self::SINGLES[$char] ?? '';
        }

        return $out;
    }

    /**
     * 片假名 -> 平假名（U+30A1-U+30F6 對應 U+3041-U+3096）。
     */
    private static function katakanaToHiragana(string $text): string
    {
        $chars = mb_str_split($text);
        foreach ($chars as &$char) {
            $code = mb_ord($char, 'UTF-8');
            if ($code >= 0x30A1 && $code <= 0x30F6) {
                $char = mb_chr($code - 0x60, 'UTF-8');
            }
        }

        return implode('', $chars);
    }

    /**
     * 轉成 [a-z0-9-] 組成的 slug 片段（不保證唯一）。
     */
    public static function slugify(string $text): string
    {
        $text = mb_strtolower($text);
        $text = preg_replace('/[^a-z0-9]+/u', '-', $text) ?? '';

        return trim($text, '-');
    }

    /**
     * 從 title/description 產生 slug 基底；無法判讀假名時改用 $fallback（例如原始 id）。
     */
    public static function slugBaseFor(string $title, ?string $description, string $fallback): string
    {
        $kana = self::extractReading($title, $description);
        $base = $kana !== null ? self::slugify(self::kanaToRomaji($kana)) : '';

        return $base !== '' ? $base : self::slugify($fallback);
    }

    /**
     * 在 $used 集合內，找出不重複的 slug（撞名加 -2, -3, ... 尾碼）。
     *
     * @param  array<string,bool>  &$used
     */
    public static function unique(string $base, array &$used): string
    {
        $base = $base !== '' ? $base : 'item';
        $slug = $base;
        $i = 2;
        while (isset($used[$slug])) {
            $slug = "{$base}-{$i}";
            $i++;
        }
        $used[$slug] = true;

        return $slug;
    }
}
