<?php

namespace App\Content\Blocks;

use App\Content\Links\LinkResolver;

/**
 * Membersihkan data blok SEBELUM disimpan. Inspektur hanya menulis nilai yang sah, tetapi permintaan Livewire bisa dibuat tangan,
 * dan data ini nantinya dicetak sebagai kelas CSS dan atribut href di halaman publik. Prinsip: nilai tak sah diganti bawaan
 * (bukan ditolak), sehingga penyimpanan sah tidak pernah gagal, dan data berbahaya tidak pernah tersimpan.
 */
final class BlockSanitizer
{
    /** Rilis 137: batas teks tombol (per bahasa). Dipakai juga oleh kolom editor (maxlength + penghitung). */
    public const BUTTON_LABEL_MAX = 320;

    /** @param array<string,array> $blocks id => blok */
    public static function clean(array $blocks, array $locales = ['id', 'en']): array
    {
        foreach ($blocks as $id => $block) {
            if (!is_array($block)) {
                continue;
            }
            // anchor tingkat blok (kolom teks bebas di editor, tanpa validasi server): dicetak ke id="..." dan ke ekspresi JS daftar isi
            if (array_key_exists('anchor', $block)) {
                $anchor = self::anchor($block['anchor']);
                if ($anchor !== $block['anchor']) {
                    $blocks[$id]['anchor'] = $anchor;
                }
            }
            // sakelar daftar isi (rilis 126): hanya true/false yang sah; nilai lain dibuang (kembali ke aturan lama: anchor terisi)
            if (array_key_exists('toc', $block)) {
                $toc = is_bool($block['toc']) ? $block['toc'] : filter_var($block['toc'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
                if ($toc === null) {
                    unset($blocks[$id]['toc']);
                } elseif ($toc !== $block['toc']) {
                    $blocks[$id]['toc'] = $toc;
                }
            }
            $type = str_replace('_', '-', strtolower((string) ($block['type'] ?? '')));
            $data = is_array($block['data'] ?? null) ? $block['data'] : [];
            $clean = self::forType($type, $data, $locales);
            if (class_exists(TocEntry::class) && TocEntry::hasSwitch($type)) {   // class_exists: pemasangan setengah jalan tidak boleh menjatuhkan penyimpanan
                $clean = TocEntry::keep($clean);   // data.toc_title: teks polos per bahasa
            }
            if ($clean !== $data || $type === 'button-builder') {
                $blocks[$id]['data'] = $clean;
            }
        }

        return $blocks;
    }

    /**
     * Pembersih untuk SATU jenis blok: Tombol (bawaan) atau modul di app/Editor/Blocks. Jenis lain dikembalikan apa adanya.
     * Komponen tampilan publik memanggil ini lagi (jaring kedua).
     */
    public static function forType(string $type, array $data, array $locales = ['id', 'en']): array
    {
        $type = str_replace('_', '-', strtolower($type));
        if ($type === 'button-builder') {
            return BoxPadding::keep($data, Spacing::keep($data, self::buttonBuilder($data, $locales)));
        }
        if (class_exists(\App\Editor\Modules::class) && ($module = \App\Editor\Modules::for($type))) {
            return BoxPadding::keep($data, Spacing::keep($data, $module::sanitize($data, $locales)));
        }
        if (CoreBlocks::handles($type)) {
            return CoreBlocks::clean($type, $data);   // tujuh blok inti: hanya kolom berisiko; non-destruktif
        }
        if ($type === 'section-divider') {
            return SectionOrnament::keep($data);   // rilis 107: kunci orn_* (hiasan latar) divalidasi; kunci lain tidak disentuh
        }

        return $data;
    }

    /**
     * Untuk SITUS PUBLIK dan pratinjau tersimpan: clean() + (a) HTML teks kaya heading/paragraph disaring RichText, dan (b) alamat
     * internal://page|article/{slug} (tautan dari dialog TipTap, juga di kartu dan gambar) diselesaikan menjadi alamat publik.
     * HTML TIDAK disaring saat SIMPAN (data editor tetap utuh); hanya saat ditampilkan kepada pengunjung.
     *
     * @param array<string,array> $blocks id => blok
     */
    public static function forPublic(array $blocks, array $locales = ['id', 'en'], ?callable $internal = null): array
    {
        $internal ??= fn (string $kind, string $slug): ?string => LinkResolver::address($kind, $slug);
        $blocks = self::clean($blocks, $locales);
        foreach ($blocks as $id => $block) {
            if (!is_array($block)) {
                continue;
            }
            $type = str_replace('_', '-', strtolower((string) ($block['type'] ?? '')));
            $data = is_array($block['data'] ?? null) ? $block['data'] : [];
            if ($type === 'heading' || $type === 'paragraph') {
                if (isset($data['text']) && is_array($data['text'])) {
                    foreach ($data['text'] as $loc => $html) {
                        $data['text'][$loc] = RichText::clean($html, $internal);
                    }
                    $blocks[$id]['data'] = $data;
                } elseif (isset($data['text']) && is_string($data['text'])) {
                    $blocks[$id]['data']['text'] = RichText::clean($data['text'], $internal);
                }
            } elseif (CoreBlocks::handles($type)) {
                $resolved = CoreBlocks::clean($type, $data, $internal);
                if ($resolved !== $data) {
                    $blocks[$id]['data'] = $resolved;
                }
            }
        }

        return $blocks;
    }

    /**
     * Anchor blok: yang sudah sah (huruf/angka/garis bawah/tanda hubung, maksimal 64, diawali huruf atau angka) TIDAK diubah; yang lain
     * dinormalkan seperti slug ("Beban Kasus" -> "beban-kasus", "x');alert(1);('" -> "x-alert-1"); bukan teks/angka atau hasilnya kosong -> "".
     */
    public static function anchor(mixed $value): string
    {
        if (is_int($value) || is_float($value)) {
            $value = (string) $value;
        }
        if (!is_string($value)) {
            return '';
        }
        if (preg_match('/^[A-Za-z0-9][A-Za-z0-9_-]{0,63}$/D', $value)) {
            return $value;
        }
        $s = strtolower(trim($value));
        $s = preg_replace('/[^a-z0-9_]+/', '-', $s) ?? '';
        $s = trim(substr($s, 0, 64), '-_');

        return $s;
    }

    /** ID item daftar berulang: dipertahankan bila sah, jika tidak dibuat baru. */
    public static function itemId(mixed $id): string
    {
        return is_string($id) && preg_match('/^[A-Za-z0-9_-]{1,40}$/D', $id)
            ? $id
            : 'itm_' . substr(bin2hex(random_bytes(5)), 0, 8);
    }

    /** Teks SATU baris per bahasa, TANPA membuang tag: dicetak lewat {{ }}, sehingga "usia <5 tahun" tidak terpotong. */
    public static function singleLines(mixed $value, array $locales, int $max): array
    {
        $value = is_array($value) ? $value : [];
        $out = [];
        foreach ($locales as $l) {
            $s = is_scalar($value[$l] ?? null) ? (string) $value[$l] : '';
            $out[$l] = mb_substr(trim(preg_replace('/[\s\x00-\x1f]+/u', ' ', $s) ?? ''), 0, $max);
        }

        return $out;
    }

    /** Teks BANYAK baris per bahasa (baris baru dipertahankan, maksimal dua berurutan), TANPA membuang tag. */
    public static function multiLines(mixed $value, array $locales, int $max): array
    {
        $value = is_array($value) ? $value : [];
        $out = [];
        foreach ($locales as $l) {
            $s = is_scalar($value[$l] ?? null) ? (string) $value[$l] : '';
            $s = str_replace(["\r\n", "\r"], "\n", $s);
            $s = preg_replace('/[\x00-\x08\x0b\x0c\x0e-\x1f\x7f]/', '', $s) ?? '';
            $s = preg_replace('/\n{3,}/', "\n\n", trim($s)) ?? '';
            $out[$l] = mb_substr($s, 0, $max);
        }

        return $out;
    }

    public static function buttonBuilder(array $data, array $locales = ['id', 'en']): array
    {
        $buttons = [];
        foreach (array_slice(array_values(array_filter($data['buttons'] ?? [], 'is_array')), 0, 12) as $b) {
            $link = is_array($b['link'] ?? null) ? $b['link'] : [];
            $kind = in_array($link['kind'] ?? null, LinkResolver::KINDS, true) ? $link['kind'] : 'url';

            $item = [
                'id' => is_string($b['id'] ?? null) && preg_match('/^[A-Za-z0-9_-]{1,40}$/D', $b['id']) ? $b['id'] : 'itm_' . substr(bin2hex(random_bytes(5)), 0, 8),
                'label' => self::locales($b['label'] ?? [], $locales, self::BUTTON_LABEL_MAX), // rilis 137: 60 -> 320
                'link' => self::link($kind, $link),
                'variant' => in_array($b['variant'] ?? null, ButtonStyle::VARIANTS, true) ? $b['variant'] : 'solid',
                'color' => in_array($b['color'] ?? null, ButtonStyle::COLORS, true) || ($b['color'] ?? null) === ButtonStyle::COLOR_CUSTOM ? $b['color'] : 'foresty',
                'size' => in_array($b['size'] ?? null, ButtonStyle::SIZES, true) ? $b['size'] : 'md',
                'icon' => is_string($b['icon'] ?? null) && preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $b['icon']) && strlen($b['icon']) <= 40 ? $b['icon'] : '',
                'icon_position' => ($b['icon_position'] ?? null) === 'right' ? 'right' : 'left',
            ];
            // Rilis 102: aksi "salin teks". Kunci baru ini hanya ditulis bila ada di masukan, supaya data lama (tanpa kunci ini) lolos
            // pembersih TANPA berubah. Hanya 'copy' yang dikenal; selain itu tautan biasa.
            if (array_key_exists('action', $b)) {
                $item['action'] = in_array($b['action'], ['copy', 'none'], true) ? $b['action'] : 'link'; // rilis 124: 'none' = pil tanpa aksi
            }
            if (array_key_exists('copy_text', $b)) {
                $item['copy_text'] = self::copyText($b['copy_text']);
            }
            if (array_key_exists('copied_label', $b)) {
                $item['copied_label'] = self::locales($b['copied_label'], $locales, 30);
            }
            // Rilis 103: kebulatan sudut; ditulis hanya bila ada di masukan (data lama tidak berubah). Di luar daftar = pil (bawaan).
            if (array_key_exists('radius', $b)) {
                $item['radius'] = is_string($b['radius']) && isset(ButtonStyle::RADII[$b['radius']]) ? $b['radius'] : ButtonStyle::RADIUS_DEFAULT;
            }
            // Rilis 124: warna Kustom (latar, teks, garis) dari palet; ditulis hanya bila ada di masukan. Tidak sah = '' (ikuti aturan bawaan).
            foreach (['bg' => ['bg', ButtonStyle::CUSTOM_BG_FIXED], 'fg' => ['text', ButtonStyle::CUSTOM_FG_FIXED], 'line' => ['border', ButtonStyle::CUSTOM_LINE_FIXED]] as $key => [$prefix, $fixed]) {
                if (array_key_exists($key, $b)) {
                    $item[$key] = ButtonStyle::paletteColor($b[$key], $prefix, $fixed);
                }
            }
            // Rilis 127: efek kaca (Mati '' | light | dark) dan kekaburannya; ditulis hanya bila ada di masukan. Tak sah = mati / bawaan.
            if (array_key_exists('glass', $b)) {
                $item['glass'] = is_string($b['glass']) && isset(ButtonStyle::GLASS[$b['glass']]) ? $b['glass'] : '';
            }
            if (array_key_exists('glass_blur', $b)) {
                $item['glass_blur'] = is_string($b['glass_blur']) && isset(ElementStyle::GLASS_BLUR[$b['glass_blur']]) ? $b['glass_blur'] : ElementStyle::GLASS_BLUR_DEFAULT;
            }
            $buttons[] = $item;
        }

        return [
            'align' => in_array($data['align'] ?? null, ButtonStyle::ALIGNS, true) ? $data['align'] : 'left',
            'stack_mobile' => (bool) ($data['stack_mobile'] ?? true),
            'buttons' => $buttons,
        ];
    }

    /** Hanya bidang yang sesuai jenisnya yang disimpan; sisanya dikosongkan (mis. berpindah dari "berkas" ke "URL" tidak membawa media_id). */
    private static function link(string $kind, array $link): array
    {
        $ref = is_scalar($link['ref'] ?? null) ? trim((string) $link['ref']) : '';
        $out = ['kind' => $kind, 'ref' => '', 'ref_label' => '', 'media_id' => null, 'url' => '', 'new_tab' => (bool) ($link['new_tab'] ?? false)];

        switch ($kind) {
            case 'page':
            case 'article':
                $id = LinkResolver::positiveInt($ref);
                $out['ref'] = $id ?: '';
                $out['ref_label'] = $id ? self::text($link['ref_label'] ?? '', 120) : '';
                // Rilis 137: anchor lintas halaman; kunci ditulis HANYA bila ada dan sah (data lama tidak berubah)
                $anchor = $id && is_string($link['anchor'] ?? null) ? LinkResolver::anchor($link['anchor']) : null;
                if ($anchor !== null) {
                    $out['anchor'] = $anchor;
                }
                break;
            case 'file':
                $id = LinkResolver::positiveInt($link['media_id'] ?? null);
                $out['media_id'] = $id ?: null;
                $out['url'] = $id ? self::text($link['url'] ?? '', 255) : ''; // hanya untuk tampilan nama berkas; tidak pernah dipakai sebagai href
                break;
            case 'url':
                $out['ref'] = LinkResolver::safeUrl($ref) ?? '';
                break;
            case 'tel':
                $out['ref'] = LinkResolver::phone($ref) ?? '';
                $out['new_tab'] = false;
                break;
            case 'mailto':
                $out['ref'] = filter_var($ref, FILTER_VALIDATE_EMAIL) ? $ref : '';
                $out['new_tab'] = false;
                break;
            case 'anchor':
                $out['ref'] = LinkResolver::anchor($ref) ?? '';
                $out['new_tab'] = false;
                break;
        }

        return $out;
    }

    private static function locales(mixed $value, array $locales, int $max): array
    {
        $value = is_array($value) ? $value : [];
        $out = [];
        foreach ($locales as $l) {
            $out[$l] = self::text($value[$l] ?? '', $max);
        }

        return $out;
    }

    /**
     * Teks yang disalin tombol "salin" (rilis 102): apa adanya (tag TIDAK dibuang, nomor rekening tidak boleh berubah), tetapi karakter kontrol
     * dibuang, spasi beruntun dirapikan, dan dipotong 200. Dicetak lewat atribut ter-escape di renderer, tidak pernah sebagai HTML.
     */
    public static function copyText(mixed $value): string
    {
        $s = is_scalar($value) ? trim((string) $value) : '';
        $s = preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $s) ?? '';

        return mb_substr(trim(preg_replace('/ {2,}/u', ' ', $s) ?? ''), 0, 200);
    }

    /** Teks polos: tag dibuang, spasi dirapikan, dipotong. (Dicetak dengan {{ }} di renderer, jadi escape tetap berlapis.) */
    private static function text(mixed $value, int $max): string
    {
        $s = is_scalar($value) ? trim(strip_tags((string) $value)) : '';

        return mb_substr(preg_replace('/\s+/u', ' ', $s) ?? '', 0, $max);
    }
}
