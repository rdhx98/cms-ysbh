<?php

namespace App\Content;

/**
 * Mengelompokkan blok menjadi SEKSI dan merakit daftar isi (TOC). Ekstraksi persis dari mesin render page-preview:
 * satu tempat untuk halaman publik, pratinjau, kanvas editor, dan isi artikel/snippet (diuji terhadap salinan logika aslinya).
 *
 * Aturan (tidak boleh berubah diam-diam):
 *  - blok bertipe section_divider (juga ditulis section-divider) TIDAK dirender sendiri; ia menutup seksi berjalan dan membuka seksi baru
 *    dengan latar/warna teks/padding/anchor dari datanya;
 *  - seksi tanpa blok dibuang; seksi awal (sebelum divider pertama) bawaan: bg-paper, text-charcoal, py-16 sm:py-24;
 *  - daftar isi (rilis 126): blok bertanda `toc` = true masuk; `toc` = false tidak; tanpa tanda = aturan lama: blok ber-anchor yang
 *    berjudul (heading: data.text; divider: data.title) masuk. Judul = data.toc_title (per bahasa) bila diisi, selain itu teks judulnya;
 *  - ID di urutan yang tidak punya blok dilewati.
 */
final class SectionBuilder
{
    public const DEFAULT_SECTION = [
        'bgClass' => 'bg-paper',
        'textClass' => 'text-charcoal',
        'padding' => 'py-16 sm:py-24',
        'anchor' => '',
    ];

    /**
     * @param array<string,array> $blocks id => blok
     * @param string[]            $order  urutan ID tingkat atas
     * @return array{sections: list<array{bgClass:string,textClass:string,padding:string,anchor:string,dividerId:?string,blocks:list<string>,ornaments?:list<array>}>, toc: list<array{title:string,anchor:string}>, tocPosition:string}
     */
    public static function group(array $blocks, array $order, array $settings, string $lang): array
    {
        $sections = [];
        $toc = [];
        $tocPosition = $settings['toc_position'] ?? 'right';

        $current = self::DEFAULT_SECTION + ['dividerId' => null, 'blocks' => []];

        foreach ($order as $blockId) {
            if (!isset($blocks[$blockId]) || !is_array($blocks[$blockId])) {
                continue;
            }
            $block = $blocks[$blockId];
            $type = str_replace('-', '_', (string) ($block['type'] ?? ''));

            // Rilis 126: aturan masuk daftar isi dan judulnya ada di tocEntry() (sakelar blok.toc, judul per bahasa data.toc_title);
            // blok tanpa sakelar tetap mengikuti aturan lama: anchor terisi dan berjudul.
            if (($entry = self::tocEntry($block, (string) $blockId, $lang)) !== null) {
                $toc[] = $entry;
            }

            if ($type === 'section_divider') {
                if (count($current['blocks']) > 0) {
                    $sections[] = $current;
                }
                $bgClass = $block['data']['background'] ?? 'bg-paper';
                $textClass = $block['data']['text_color'] ?? 'text-gray-900';
                if ($textClass === 'text-auto') {
                    // Rilis 59: "Otomatis" = teks yang terbaca di atas latar (text-{slot}-on dari palet); tanpa kelas Palette = gelap seperti dulu
                    $textClass = class_exists(\App\Content\Palette::class) ? \App\Content\Palette::autoText($bgClass) : 'text-charcoal';
                }
                $current = [
                    'bgClass' => $bgClass,
                    'textClass' => $textClass,
                    'padding' => $block['data']['padding'] ?? 'py-16 sm:py-24',
                    // sakelar daftar isi NYALA tanpa anchor: seksi memakai ID pemisahnya sebagai id (rilis 126)
                    'anchor' => Blocks\TocEntry::flag($block) === true ? Blocks\TocEntry::anchor($block, (string) $blockId) : ($block['anchor'] ?? ''),
                    'dividerId' => (string) $blockId,
                    'blocks' => [],
                ];
                // Rilis 107: hiasan latar (SVG dari File Manager). Rilis 121: daftar LAPIS (dasar + tambahan), paling belakang lebih dulu. Kunci HANYA ada
                // bila ada lapis yang sah, sehingga seksi lain tidak berubah bentuk.
                if (($orns = Blocks\SectionOrnament::layersFromData(is_array($block['data'] ?? null) ? $block['data'] : [])) !== []) {
                    $current['ornaments'] = $orns;
                }
                continue;
            }

            $current['blocks'][] = $blockId;
        }

        if (count($current['blocks']) > 0) {
            $sections[] = $current;
        }

        return ['sections' => $sections, 'toc' => $toc, 'tocPosition' => $tocPosition];
    }

    /**
     * Satu entri daftar isi untuk sebuah blok, atau null bila blok itu tidak masuk / tidak berjudul.
     * Tanpa sakelar `toc`: persis aturan lama (anchor terisi + judul bahasa ini). Dengan `toc` = true: judul yang kosong di bahasa ini
     * dilengkapi dari bahasa lain (EN, ID, ...), dan anchor kosong diganti ID blok.
     *
     * @return array{title:string,anchor:string}|null
     */
    public static function tocEntry(array $block, string $blockId, string $lang): ?array
    {
        if (! Blocks\TocEntry::included($block)) {
            return null;
        }
        $title = trim(self::tocTitle($block, $lang));
        if (empty($title) && Blocks\TocEntry::flag($block) === true) {
            foreach (Blocks\TocEntry::languages($block) as $other) {
                if ($other !== $lang && ! empty($t = trim(self::tocTitle($block, $other)))) {
                    $title = $t;
                    break;
                }
            }
        }
        if (empty($title)) {
            return null;
        }

        return ['title' => $title, 'anchor' => Blocks\TocEntry::anchor($block, $blockId)];
    }

    /** Judul daftar isi sebuah blok untuk SATU bahasa, tanpa cadangan bahasa: data.toc_title, lalu teks Judul / judul Pemisah Seksi / data.title. */
    public static function tocTitle(array $block, string $lang): string
    {
        $type = str_replace('-', '_', strtolower((string) ($block['type'] ?? '')));
        $data = is_array($block['data'] ?? null) ? $block['data'] : [];
        if (($own = Blocks\TocEntry::own($data, $lang)) !== '') {
            return $own;
        }
        $title = '';
        if ($type === 'heading') {
            $title = self::plainTitle(self::text($data['text'] ?? '', $lang));
        } elseif ($type === 'section_divider') {
            $title = self::plainTitle(self::text($data['title'] ?? '', $lang));
        }
        if (empty($title) && ! empty($data['title'])) {
            $title = self::plainTitle(self::text($data['title'], $lang));
        }

        return $title;
    }

    /**
     * Banner atas (rilis 27): ID blok PERTAMA yang dirender di halaman (blok pertama seksi pertama yang punya blok; pemisah seksi tidak dihitung)
     * bila blok itu gambar berlebar penuh (type image, data.width "w-screen"); selain itu null. Daftar isi menunggu sampai banner ini terlewati.
     * Hanya blok gambar: blok layar penuh lain (video, kartu) tetap memakai aturan tumpang tindih biasa.
     *
     * @param list<array{blocks:list<string>}> $sections hasil group()['sections']
     * @param array<string,array>              $blocks   id => blok
     */
    public static function topBanner(array $sections, array $blocks): ?string
    {
        foreach ($sections as $section) {
            $first = $section['blocks'][0] ?? null;
            if ($first === null) {
                continue;
            }
            $block = $blocks[$first] ?? null;
            $data = is_array($block) && is_array($block['data'] ?? null) ? $block['data'] : [];

            return is_array($block) && str_replace('_', '-', strtolower((string) ($block['type'] ?? ''))) === 'image' && ($data['width'] ?? null) === 'w-screen'
                ? (string) $first
                : null;
        }

        return null;
    }

    /**
     * Judul daftar isi: tag dibuang, lalu entitas diuraikan (rilis 111). Teks heading tersimpan sebagai HTML yang sudah ter-escape
     * (apostrof = "&#039;"); komponen daftar isi mencetaknya dengan {{ }} yang meng-escape sekali lagi, sehingga tanpa uraian ini
     * "YSBH's" tampil sebagai "YSBH&#039;s". Urutannya penting: uraikan SESUDAH strip_tags, supaya "&lt;b&gt;" yang diketik
     * pengguna tetap teks biasa (dicetak satu kali ter-escape) dan tidak menjadi tag.
     */
    private static function plainTitle(string $html): string
    {
        return html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    /** Teks dari bidang yang bisa berupa string atau peta bahasa: bahasa diminta, lalu id, lalu elemen pertama. */
    private static function text(mixed $field, string $lang): string
    {
        if (is_array($field)) {
            $value = $field[$lang] ?? ($field['id'] ?? (reset($field) ?: ''));
        } else {
            $value = $field ?? '';
        }

        return is_scalar($value) ? (string) $value : '';
    }
}
