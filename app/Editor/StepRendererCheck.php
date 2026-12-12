<?php

namespace App\Editor;

use App\Content\Blocks\StepStyle;

/**
 * Rilis 141: memeriksa apakah renderer Grup Langkah di PROYEK (resources/views/components/blocks/render/step-group.blade.php, berkas milik proyek
 * yang disalin dari opsional/render-step-group/) sudah sebaru panelnya. Renderer lama tidak mengenal Orientasi Horizontal + poros Bawah/Tengah,
 * Balik urutan, Titik + label di horizontal, atau font/ukuran: panel menyimpan nilainya tetapi tampilan tidak berubah. Pemeriksaan murni
 * (membaca teks berkas); panel memakainya untuk menampilkan catatan.
 *
 * Penanda: baris `{{-- step-renderer: N --}}` di renderer. Tanpa penanda = 0 (lebih lama dari rilis 141).
 */
final class StepRendererCheck
{
    /** Versi penanda di teks renderer; 0 bila tidak ada. */
    public static function versionOf(string $contents): int
    {
        return preg_match('/step-renderer:\s*(\d{1,4})/', $contents, $m) === 1 ? (int) $m[1] : 0;
    }

    /**
     * @return array{ok:bool,version:int,need:int,path:?string}  ok = renderer cukup baru; path null bila renderer tidak ditemukan
     */
    public static function inspect(?string $path): array
    {
        $need = StepStyle::RENDERER_VERSION;
        if ($path === null || !is_file($path) || !is_readable($path)) {
            return ['ok' => false, 'version' => 0, 'need' => $need, 'path' => null];
        }
        $version = self::versionOf((string) file_get_contents($path));

        return ['ok' => $version >= $need, 'version' => $version, 'need' => $need, 'path' => $path];
    }

    /** Untuk Blade: cari berkas lewat pencari tampilan Laravel; gagal = dianggap tidak ditemukan (catatan tampil). */
    public static function status(): array
    {
        $path = null;
        try {
            $path = app('view')->getFinder()->find('components.blocks.render.step-group');
        } catch (\Throwable) {
            $path = null;
        }

        return self::inspect(is_string($path) ? $path : null);
    }
}
