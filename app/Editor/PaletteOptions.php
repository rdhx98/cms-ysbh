<?php

namespace App\Editor;

use App\Content\Palette;
use App\Content\PublicLookup;

/**
 * Rilis 58: pilihan warna untuk kontrol swatches, diambil dari PALET (Pengaturan > Menu > Palet) menggantikan config('cms.design.*_colors').
 *
 *   PaletteOptions::colors('bg_colors')  ->  [['name'=>'Hijau Forest','value'=>'bg-forest'], ..., ['name'=>'Kustom 1','value'=>'bg-custom-1']]
 *
 * Nama kunci sengaja SAMA dengan config('cms.design.*') supaya pemanggil tinggal mengganti satu panggilan. Pilihan di luar palet (Putih, Transparan)
 * tetap ditambahkan. Slot kustom yang kosong tidak tampil. Pengaturan opsional di config/cms.php:
 *   'palette' => ['pickers' => true,                      // false = kembali memakai config('cms.design.*') seperti sebelum rilis 58
 *                 'hide' => ['card_bg_colors' => ['amber']]]  // slot yang disembunyikan dari picker tertentu
 */
final class PaletteOptions
{
    /** kunci config('cms.design.*') => [jenis, pilihan tetap di luar palet] */
    private const MAP = [
        'bg_colors' => ['bg', ['white']],
        'card_bg_colors' => ['bg', ['white', 'transparent']],
        'mini_bg_colors' => ['bg', ['white']],
        'text_colors' => ['text', ['white']],
        'card_border_colors' => ['border', ['transparent', 'white']],
        'avatar_border_colors' => ['border', ['white']],
        'eyebrow_colors' => ['hex', []],
    ];

    public static function enabled(): bool
    {
        return ! function_exists('config') || (bool) config('cms.palette.pickers', true);
    }

    /**
     * Warna palet situs untuk panel warna Tiptap (rilis 133): [[#HEX, nama], ...]. Hex tetap (bukan var(--color-x)): penyaring RichText hanya
     * menerima hex/rgb/hsl/nama warna, dan teks lama tidak berubah warna bila palet diubah kemudian. Slot tanpa hex dan hex yang sama dengan
     * $exclude (preset bawaan toolbar, tanpa memperhatikan huruf besar/kecil) dilewati; hex yang sama dari dua slot hanya tampil sekali.
     *
     * @param list<string> $exclude daftar hex yang sudah ada di panel
     * @return list<array{0:string,1:string}>
     */
    public static function textSwatches(array $exclude = []): array
    {
        $seen = array_map(fn ($h) => strtolower((string) $h), $exclude);
        $out = [];

        try {
            foreach (self::colors('text_colors') as $o) {
                $hex = strtoupper(trim((string) ($o['hex'] ?? '')));
                if (preg_match('/^#[0-9A-F]{6}$/D', $hex) !== 1 || in_array(strtolower($hex), $seen, true)) {
                    continue;
                }
                $seen[] = strtolower($hex);
                $name = trim((string) ($o['name'] ?? ''));
                $out[] = [$hex, $name !== '' ? $name : $hex];
            }
        } catch (\Throwable) {
            return [];   // palet tidak terbaca: panel tetap memakai preset bawaan
        }

        return $out;
    }

    /** @return list<array<string,mixed>> */
    public static function colors(string $configKey): array
    {
        if (! isset(self::MAP[$configKey]) || ! self::enabled() || ! class_exists(Palette::class)) {
            return function_exists('config') ? (array) config('cms.design.' . $configKey, []) : [];
        }

        [$kind, $extra] = self::MAP[$configKey];
        $hide = function_exists('config') ? (array) config('cms.palette.hide.' . $configKey, []) : [];

        try {
            $palette = PublicLookup::palette();
        } catch (\Throwable) {
            $palette = Palette::defaults();   // PublicLookup / basis data tidak tersedia: pakai warna bawaan, jangan jatuhkan editor
        }

        return Palette::swatchOptions($kind, $palette, array_values(array_map('strval', $hide)), $extra);
    }
}
