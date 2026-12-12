<?php

namespace App\Editor;

/**
 * Rilis 143: nomor kontainer (Kolom, Grup Langkah) menurut urutan dokumen, per jenis: "Kolom #1", "Kolom #2", ...
 *
 * Angka yang sama dipakai menu "Pindahkan ke…" (ManagesBlockStructure::moveTargets), baris outline, dan kepala panel Properti, supaya penulis yang
 * punya banyak blok Kolom tahu blok mana yang "Kolom #3". MURNI (tanpa Laravel): menerima peta blok (id => ['type','data']) dan urutan tingkat atas.
 *
 * Urutan dokumen = tingkat atas berurutan; tiap kontainer langsung diikuti isinya (kunci data `children` atau berakhiran `_zone`, menurut urutan
 * kunci di data). Sama dengan structureWalk() dan dengan versi JavaScript di resources/js/editor.js (containerNumbers).
 */
final class ContainerNumbers
{
    /**
     * @param array<string,array<string,mixed>> $content
     * @param list<string>                      $order
     * @return array<string,int> id kontainer => nomor di antara kontainer sejenis (mulai 1)
     */
    public static function map(array $content, array $order): array
    {
        $numbers = [];
        $count = [];
        $seen = [];
        $visit = function (string $id) use (&$visit, &$numbers, &$count, &$seen, $content): void {
            if (isset($seen[$id]) || !isset($content[$id]) || !is_array($content[$id])) {
                return;
            }
            $seen[$id] = true;
            $type = BlockPalette::canonical((string) ($content[$id]['type'] ?? ''));
            if (BlockPalette::isContainer($type)) {
                $numbers[$id] = $count[$type] = ($count[$type] ?? 0) + 1;
            }
            foreach ($content[$id]['data'] ?? [] as $key => $value) {
                if (is_array($value) && ($key === 'children' || str_ends_with((string) $key, '_zone'))) {
                    foreach ($value as $child) {
                        if (is_string($child)) {
                            $visit($child);
                        }
                    }
                }
            }
        };
        foreach ($order as $id) {
            if (is_string($id)) {
                $visit($id);
            }
        }

        return $numbers;
    }
}
