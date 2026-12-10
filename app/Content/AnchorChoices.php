<?php

namespace App\Content;

use App\Content\Blocks\TocEntry;

/**
 * Daftar tujuan untuk pemilih tautan jenis "Anchor (#)" di editor (rilis 127), supaya penulis memilih dari daftar, bukan mengetik nama anchor.
 *
 * Isi: blok TINGKAT ATAS yang sudah punya anchor, ditambah Judul dan Pemisah Seksi yang punya judul tetapi belum punya anchor
 * (`anchor` = '' : memilihnya membuat anchor otomatis lewat ensureBlockAnchor). Urutan = urutan dokumen. Murni (tanpa Laravel).
 *
 * Mengapa hanya tingkat atas: anchor dicetak per blok tingkat atas dan daftar isi hanya membaca tingkat atas; blok di dalam Kolom / Grup
 * tidak ditawarkan supaya tidak ada tujuan yang tampak sah tetapi tidak pernah dicetak.
 */
final class AnchorChoices
{
    /** Batas daftar yang dikirim ke browser (halaman sangat panjang tetap ringan). */
    public const MAX = 200;

    /**
     * @param array<string,array> $blocks id => blok
     * @param string[]            $order  urutan ID tingkat atas
     * @return list<array{id:string,anchor:string,title:string,type:string,toc:bool}>
     */
    public static function build(array $blocks, array $order): array
    {
        $out = [];
        foreach ($order as $id) {
            $block = $blocks[$id] ?? null;
            if (! is_array($block)) {
                continue;
            }
            $anchor = is_string($block['anchor'] ?? null) ? trim($block['anchor']) : '';
            $type = (string) ($block['type'] ?? '');
            $switch = TocEntry::hasSwitch($type);
            $title = $switch ? self::title($block) : '';
            if ($anchor === '' && ($title === '' || ! $switch)) {
                continue; // tanpa anchor dan tanpa judul yang bisa dijadikan anchor: bukan tujuan
            }
            $out[] = [
                'id' => (string) $id,
                'anchor' => $anchor,
                'title' => $title,
                'type' => TocEntry::type($type),
                'toc' => TocEntry::included($block),
            ];
            if (count($out) >= self::MAX) {
                break;
            }
        }

        return $out;
    }

    /** Judul untuk daftar: bahasa sumber (EN) lebih dulu, lalu ID, lalu bahasa lain yang terisi. */
    private static function title(array $block): string
    {
        foreach (TocEntry::languages($block) as $lang) {
            $t = trim(SectionBuilder::tocTitle($block, $lang));
            if ($t !== '') {
                return mb_strlen($t) > 80 ? rtrim(mb_substr($t, 0, 80)) . '…' : $t;
            }
        }

        return '';
    }
}
