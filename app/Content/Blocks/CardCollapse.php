<?php

namespace App\Content\Blocks;

/**
 * Elemen kartu "Lipat / Selengkapnya" (rilis 129, elementType `collapse`). Murni, tanpa Laravel.
 *
 * Penanda di dalam sebuah kolom kartu: SEMUA elemen di BAWAH penanda itu (di kolom yang sama) ikut terlipat di situs publik, dan satu tombol
 * ("Selengkapnya" / "Lebih sedikit") di bawah kelompok itu membuka dan menutupnya (Alpine x-collapse, seperti FAQ). Hanya penanda PERTAMA di
 * sebuah kolom yang berlaku. Di kanvas editor semuanya tetap terbuka dan penanda tampil sebagai pita, supaya elemen di bawahnya tetap bisa dipilih.
 *
 * Data (tanpa migrasi; elemen lain tidak berubah):
 *   data.content.more / less : teks tombol per bahasa ({id,en,...}); bahasa kosong jatuh ke bahasa lain lalu ke teks bawaan
 *   data.style.look  : link (bawaan, teks + panah) | outline (tombol berbingkai)
 *   data.style.align : start (bawaan) | center | end
 *   data.style.open  : true = terbuka dari awal
 *   data.style.margin: jarak bawah (ElementStyle::margin)
 * Semua nilai disaring ke daftar putih karena dicetak ke atribut class; teks tombol dicetak ter-escape oleh Blade.
 *
 * Kelas ditulis lengkap supaya terbaca pemindai Tailwind:
 * justify-start justify-center justify-end border-gray-300 rounded-full
 */
final class CardCollapse
{
    public const TYPE = 'collapse';

    public const LOOKS = ['link' => 'Teks', 'outline' => 'Tombol'];

    public const ALIGNS = ['start' => 'Kiri', 'center' => 'Tengah', 'end' => 'Kanan'];

    private const ALIGN_CLASS = ['start' => 'justify-start', 'center' => 'justify-center', 'end' => 'justify-end'];

    private const LOOK_CLASS = [
        'link' => 'gap-1.5 text-sm font-semibold text-foresty underline-offset-4 hover:underline',
        'outline' => 'gap-1.5 rounded-full border border-gray-300 bg-white px-4 py-1.5 text-sm font-semibold text-gray-700 hover:border-foresty hover:text-foresty',
    ];

    public const LABEL_MAX = 60;

    private const DEFAULT_LABELS = [
        'id' => ['more' => 'Selengkapnya', 'less' => 'Lebih sedikit'],
        'en' => ['more' => 'Show more', 'less' => 'Show less'],
    ];

    public static function is(mixed $elementType): bool
    {
        return $elementType === self::TYPE;
    }

    public static function look(array $style): string
    {
        $v = $style['look'] ?? null;

        return is_string($v) && isset(self::LOOK_CLASS[$v]) ? $v : 'link';
    }

    public static function lookClass(array $style): string
    {
        return self::LOOK_CLASS[self::look($style)];
    }

    public static function align(array $style): string
    {
        $v = $style['align'] ?? null;

        return is_string($v) && isset(self::ALIGN_CLASS[$v]) ? $v : 'start';
    }

    public static function alignClass(array $style): string
    {
        return self::ALIGN_CLASS[self::align($style)];
    }

    /** true / "1" / "true" / 1 = terbuka dari awal; selain itu tertutup. */
    public static function isOpen(array $style): bool
    {
        return LayoutStyle::flag($style["open"] ?? null, false);
    }

    /**
     * Teks tombol untuk satu bahasa. $content = data.content ({more:{id,en}, less:{id,en}}); teks bahasa itu bila ada, lalu bahasa lain
     * (id, en, lalu yang pertama terisi), lalu teks bawaan menurut bahasa halaman (id = Indonesia, lainnya = Inggris).
     *
     * @return array{more:string,less:string}
     */
    public static function labels(array $content, string $lang): array
    {
        $defaults = self::DEFAULT_LABELS[$lang] ?? self::DEFAULT_LABELS['en'];
        $out = [];
        foreach (['more', 'less'] as $key) {
            $out[$key] = self::label($content[$key] ?? null, $lang) ?: $defaults[$key];
        }

        return $out;
    }

    private static function label(mixed $value, string $lang): string
    {
        if (is_string($value)) {
            return self::clip($value);
        }
        if (! is_array($value)) {
            return '';
        }
        foreach ([$lang, 'id', 'en'] as $k) {
            if (isset($value[$k]) && ($t = self::clip($value[$k])) !== '') {
                return $t;
            }
        }
        foreach ($value as $v) {
            if (($t = self::clip($v)) !== '') {
                return $t;
            }
        }

        return '';
    }

    /** Teks polos, satu baris, maksimal LABEL_MAX huruf. */
    public static function clip(mixed $value): string
    {
        $s = is_scalar($value) ? trim(strip_tags((string) $value)) : '';

        return mb_substr(preg_replace('/\s+/u', ' ', $s) ?? '', 0, self::LABEL_MAX);
    }

    /**
     * Pisahkan isi satu kolom: [yang selalu tampil, penanda atau null, yang terlipat]. Penanda pertama berlaku; penanda berikutnya
     * (di kelompok terlipat) dibuang supaya tidak mencetak apa pun.
     *
     * @param list<mixed> $children elemen kolom ({elementType, ...}) apa adanya
     * @return array{0:list<array>,1:?array,2:list<array>}
     */
    public static function split(array $children): array
    {
        $head = [];
        $marker = null;
        $tail = [];
        foreach ($children as $el) {
            if (! is_array($el)) {
                continue;
            }
            $isMarker = self::is($el['elementType'] ?? null);
            if ($marker === null) {
                if ($isMarker) {
                    $marker = $el;
                } else {
                    $head[] = $el;
                }
            } elseif (! $isMarker) {
                $tail[] = $el;
            }
        }

        return [$head, $marker, $tail];
    }
}
