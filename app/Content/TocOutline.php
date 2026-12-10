<?php

namespace App\Content;

use App\Content\Blocks\TocEntry;

/**
 * Ringkasan daftar isi untuk panel "Halaman" di editor (rilis 126): entri yang AKAN muncul, bahasa yang judulnya belum diisi,
 * dan peringatan (anchor kembar, tautan anchor yang tujuannya tidak ada, blok bertanda daftar isi yang tidak akan tampil).
 *
 * Murni (tanpa Laravel) dan memakai SectionBuilder untuk menentukan entri, sehingga ringkasan di editor SELALU sama dengan
 * daftar isi yang dicetak di halaman publik.
 */
final class TocOutline
{
    /**
     * @param array<string,array> $blocks  id => blok
     * @param string[]            $order   urutan ID tingkat atas
     * @param string[]            $locales bahasa aktif
     * @return array{position:string,entries:list<array>,duplicates:list<array>,dangling:list<array>,nested:list<array>}
     */
    public static function build(array $blocks, array $order, array $settings, array $locales = ['id', 'en']): array
    {
        $locales = $locales === [] ? ['id', 'en'] : array_values($locales);
        $position = (string) ($settings['toc_position'] ?? 'right');

        // entri: blok tingkat atas dalam urutan dokumen (sama dengan SectionBuilder::group)
        $entries = [];
        $rootIds = [];
        foreach ($order as $id) {
            $block = $blocks[$id] ?? null;
            if (! is_array($block)) {
                continue;
            }
            $rootIds[(string) $id] = true;
            if (! TocEntry::included($block)) {
                continue;
            }
            $missing = [];
            $titles = [];
            $shown = null;
            foreach ($locales as $lang) {
                $e = SectionBuilder::tocEntry($block, (string) $id, (string) $lang);
                $titles[$lang] = $e['title'] ?? '';
                if (trim(SectionBuilder::tocTitle($block, (string) $lang)) === '') {
                    $missing[] = (string) $lang;
                }
            }
            // judul yang ditampilkan di ringkasan: bahasa bawaan situs (EN) lebih dulu, lalu bahasa lain
            foreach ([...TocEntry::SOURCE_LOCALES, ...$locales] as $lang) {
                if (($titles[$lang] ?? '') !== '') {
                    $shown = ['title' => $titles[$lang]];
                    break;
                }
            }
            $entries[] = [
                'id' => (string) $id,
                'type' => TocEntry::type($block['type'] ?? ''),
                'title' => (string) ($shown['title'] ?? ''),
                'titles' => $titles,
                'anchor' => TocEntry::anchor($block, (string) $id),
                'missing' => $missing, // bahasa yang judulnya BELUM diisi sendiri (entri tetap tampil dengan bahasa cadangan)
                'empty' => $shown === null,
                'legacy' => TocEntry::flag($block) === null,
            ];
        }

        // alamat yang ada di halaman: id elemen = anchor, atau ID blok bila anchor kosong
        $targets = [];
        $owners = [];
        foreach ($blocks as $id => $block) {
            if (! is_array($block)) {
                continue;
            }
            $effective = TocEntry::anchor($block, (string) $id);
            $targets[(string) $id] = true;
            if ($effective !== '') {
                $targets[$effective] = true;
                $owners[$effective][] = (string) $id;
            }
        }
        $duplicates = [];
        foreach ($owners as $anchor => $ids) {
            if (count($ids) > 1) {
                $duplicates[] = ['anchor' => (string) $anchor, 'ids' => $ids];
            }
        }

        // tautan anchor yang tujuannya tidak ada
        $dangling = [];
        foreach ($blocks as $id => $block) {
            if (! is_array($block)) {
                continue;
            }
            foreach (self::anchorRefs($block['data'] ?? []) as $ref) {
                if (! isset($targets[$ref])) {
                    $dangling[] = ['id' => (string) $id, 'ref' => $ref];
                }
            }
        }

        // blok bertanda daftar isi yang berada di dalam kolom/grup: daftar isi hanya membaca blok tingkat atas
        $nested = [];
        foreach ($blocks as $id => $block) {
            if (is_array($block) && ! isset($rootIds[(string) $id]) && TocEntry::flag($block) === true && TocEntry::hasSwitch($block['type'] ?? '')) {
                $nested[] = ['id' => (string) $id, 'type' => TocEntry::type($block['type'] ?? '')];
            }
        }

        return ['position' => $position, 'entries' => $entries, 'duplicates' => $duplicates, 'dangling' => $dangling, 'nested' => $nested];
    }

    /**
     * Semua tujuan tautan berjenis anchor di dalam data sebuah blok ({kind:"anchor", ref:"..."}), tanpa tanda "#", tanpa pengulangan.
     *
     * @return list<string>
     */
    public static function anchorRefs(mixed $data): array
    {
        $found = [];
        $walk = function (mixed $node) use (&$walk, &$found): void {
            if (! is_array($node)) {
                return;
            }
            if (($node['kind'] ?? null) === 'anchor' && is_string($node['ref'] ?? null)) {
                $ref = ltrim(trim($node['ref']), '#');
                if ($ref !== '') {
                    $found[$ref] = true;
                }
            }
            foreach ($node as $child) {
                if (is_array($child)) {
                    $walk($child);
                }
            }
        };
        $walk($data);

        return array_keys($found);
    }
}
