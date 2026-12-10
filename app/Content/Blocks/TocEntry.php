<?php

namespace App\Content\Blocks;

/**
 * Daftar isi (rilis 126): aturan "blok ini masuk daftar isi atau tidak", anchor-nya, dan judul per bahasanya.
 *
 * Data (tanpa migrasi, semua opsional):
 *  - blok.toc        : true = masuk, false = tidak masuk, TIDAK ADA = aturan lama (masuk bila anchor terisi). Data lama tidak berubah arti.
 *  - blok.anchor     : SATU untuk semua bahasa (alamat teknis di URL, mis. #research-focus). Tidak diterjemahkan, supaya tautan
 *                      yang dibagikan tetap mengarah ke bagian yang sama saat pengunjung berganti bahasa.
 *  - data.toc_title  : {bahasa: teks polos}, opsional. Kosong = memakai teks Judul (atau judul Pemisah Seksi) bahasa itu.
 *
 * Hanya Judul dan Pemisah Seksi yang punya sakelar di editor, tetapi mesin seksi menghormati `toc` pada blok apa pun.
 * Kelas ini murni (tanpa Laravel): dipakai SectionBuilder (situs publik, kanvas), editor (anchor otomatis), dan tes.
 */
final class TocEntry
{
    /** Jenis blok yang punya sakelar "Tampilkan di daftar isi" di inspektur. */
    public const TYPES = ['heading', 'section-divider'];

    public const TITLE_MAX = 120;

    public const ANCHOR_MAX = 64;

    /** Panjang slug otomatis (lebih pendek dari batas anchor, memberi ruang untuk akhiran "-2", "-3"). */
    public const SLUG_MAX = 48;

    /** Urutan bahasa sumber slug otomatis: bahasa bawaan situs (EN) lebih dulu, lalu ID, lalu bahasa lain. */
    public const SOURCE_LOCALES = ['en', 'id'];

    /** "section_divider" dan "section-divider" dianggap sama. */
    public static function type(mixed $type): string
    {
        return str_replace('_', '-', strtolower((string) $type));
    }

    public static function hasSwitch(mixed $type): bool
    {
        return in_array(self::type($type), self::TYPES, true);
    }

    /** true / false bila pemilik halaman memilihnya; null = belum pernah (aturan lama). */
    public static function flag(array $block): ?bool
    {
        return array_key_exists('toc', $block) && is_bool($block['toc']) ? $block['toc'] : null;
    }

    /** Masuk daftar isi? Tanpa sakelar = aturan lama: anchor terisi. */
    public static function included(array $block): bool
    {
        $flag = self::flag($block);

        return $flag ?? ! empty($block['anchor']);
    }

    /**
     * Anchor yang dicetak sebagai id elemen dan dipakai tautan daftar isi. Anchor terisi dipakai apa adanya; sakelar NYALA tetapi anchor
     * kosong memakai ID blok (selalu sah dan unik), sehingga daftar isi tidak pernah menaut ke elemen yang tidak ada.
     */
    public static function anchor(array $block, string $blockId): string
    {
        $anchor = is_string($block['anchor'] ?? null) ? $block['anchor'] : '';
        if ($anchor !== '') {
            return $anchor;
        }

        return self::flag($block) === true ? $blockId : '';
    }

    /** Judul khusus daftar isi untuk satu bahasa ('' bila tidak diisi). */
    public static function own(array $data, string $lang): string
    {
        $map = $data['toc_title'] ?? null;

        return is_array($map) && is_string($map[$lang] ?? null) ? trim($map[$lang]) : '';
    }

    /** Bersihkan data.toc_title: {bahasa: teks polos}, tag dibuang, spasi dirapikan, dibatasi TITLE_MAX. Kunci lain tidak disentuh. */
    public static function keep(array $data): array
    {
        if (! array_key_exists('toc_title', $data)) {
            return $data;
        }
        $out = [];
        if (is_array($data['toc_title'])) {
            foreach ($data['toc_title'] as $lang => $text) {
                if (! is_string($lang) || ! preg_match('/^[a-z]{2}(?:-[A-Za-z]{2})?$/D', $lang)) {
                    continue;
                }
                $out[$lang] = self::cleanTitle($text);
            }
        }
        $data['toc_title'] = $out;

        return $data;
    }

    private static function cleanTitle(mixed $text): string
    {
        if (! is_scalar($text)) {
            return '';
        }
        $s = html_entity_decode(strip_tags((string) $text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $s = trim(preg_replace('/\s+/u', ' ', $s) ?? '');

        return mb_strlen($s) > self::TITLE_MAX ? rtrim(mb_substr($s, 0, self::TITLE_MAX)) : $s;
    }

    // ------------------------------------------------------------------ anchor otomatis

    /**
     * Slug dari sebuah judul: huruf kecil ASCII, angka, dan tanda hubung; tanpa tanda hubung di tepi; maksimal SLUG_MAX
     * (dipotong di batas kata bila memungkinkan). '' bila judul tidak menyisakan huruf atau angka.
     */
    public static function slugFromTitle(string $plain): string
    {
        $s = trim($plain);
        if ($s === '') {
            return '';
        }
        if (function_exists('transliterator_transliterate')) {
            $t = @transliterator_transliterate('Any-Latin; Latin-ASCII', $s);
            if (is_string($t) && $t !== '') {
                $s = $t;
            }
        } elseif (function_exists('iconv')) {
            $t = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $s);
            if (is_string($t) && $t !== '') {
                $s = $t;
            }
        }
        $s = strtolower($s);
        $s = trim(preg_replace('/[^a-z0-9]+/', '-', $s) ?? '', '-');
        if (strlen($s) > self::SLUG_MAX) {
            $s = substr($s, 0, self::SLUG_MAX);
            $cut = strrpos($s, '-');
            if ($cut !== false && $cut >= (int) (self::SLUG_MAX / 2)) {
                $s = substr($s, 0, $cut);
            }
            $s = trim($s, '-');
        }

        return $s;
    }

    /**
     * Anchor unik: $base bila belum dipakai, selain itu "$base-2", "$base-3", ... (batas ANCHOR_MAX huruf).
     *
     * @param array<string,true> $taken anchor yang sudah dipakai (kunci = anchor)
     */
    public static function unique(string $base, array $taken): string
    {
        if ($base !== '' && ! isset($taken[$base])) {
            return $base;
        }
        $root = $base === '' ? 'bagian' : (preg_replace('/-\d+$/', '', $base) ?: $base);
        for ($n = 2; $n < 1000; $n++) {
            $suffix = "-$n";
            $candidate = substr($root, 0, self::ANCHOR_MAX - strlen($suffix)) . $suffix;
            if (! isset($taken[$candidate])) {
                return $candidate;
            }
        }

        return $root . '-' . substr(bin2hex(random_bytes(3)), 0, 6);
    }

    /**
     * Bahasa yang mungkin berisi judul sebuah blok, berurutan: bahasa sumber (EN, ID) dulu, lalu bahasa lain yang muncul di data blok.
     *
     * @return list<string>
     */
    public static function languages(array $block): array
    {
        $data = is_array($block['data'] ?? null) ? $block['data'] : [];
        $langs = self::SOURCE_LOCALES;
        foreach ([$data['toc_title'] ?? null, $data['text'] ?? null, $data['title'] ?? null] as $map) {
            if (is_array($map)) {
                foreach (array_keys($map) as $l) {
                    if (is_string($l) && ! in_array($l, $langs, true)) {
                        $langs[] = $l;
                    }
                }
            }
        }

        return $langs;
    }

    /**
     * Anchor otomatis untuk sebuah blok yang baru dinyalakan sakelarnya: dari judul bahasa bawaan (EN), lalu ID, lalu bahasa lain;
     * tanpa judul sama sekali = ID blok. Selalu lolos BlockSanitizer::anchor dan unik terhadap $taken.
     *
     * @param array<string,true> $taken
     */
    public static function autoAnchor(array $block, string $blockId, array $taken, ?callable $titleFor = null): string
    {
        $langs = self::languages($block);
        $slug = '';
        if ($titleFor !== null) {
            foreach ($langs as $lang) {
                $slug = self::slugFromTitle((string) $titleFor($lang));
                if ($slug !== '') {
                    break;
                }
            }
        }
        if ($slug === '') {
            return isset($taken[$blockId]) ? self::unique($blockId, $taken) : $blockId;
        }

        // tautan anchor di editor (LinkResolver::anchor) wajib diawali huruf; slug yang diawali angka diberi awalan
        if (ctype_digit($slug[0])) {
            $slug = 'bagian-' . $slug;
        }

        return self::unique($slug, $taken);
    }
}
