<?php

namespace App\Content\Blocks;

/**
 * Gaya tombol -> kelas Tailwind. SEMUA kelas ditulis utuh di berkas ini (tidak dirakit dari potongan string),
 * supaya pemindai Tailwind menemukannya dan gaya tidak hilang saat build. Nilai di luar daftar jatuh ke bawaan:
 * data dari browser tidak bisa menyisipkan kelas sembarang.
 */
final class ButtonStyle
{
    public const VARIANTS = ['solid', 'outline', 'ghost'];
    public const COLORS = ['foresty', 'coral', 'aurum', 'charcoal', 'white'];
    /** Rilis 124: 'xs' ditambahkan di depan (pil kecil, mis. daftar label di kartu). Nilai lama tidak berubah. */
    public const SIZES = ['xs', 'sm', 'md', 'lg'];
    public const ALIGNS = ['left', 'center', 'right'];
    /** Aksi tombol (rilis 102): tautan biasa, atau menyalin teks ke papan klip (mis. nomor rekening). */
    public const ACTIONS = ['link', 'copy', 'none'];

    /**
     * Rilis 124: warna "Kustom" (`color = custom`): latar (`bg`), teks (`fg`) dan garis (`line`) dipilih dari PALET. Nilai tersimpan berupa kelas
     * `bg-{slot}` / `text-{slot}` / `border-{slot}`; selain slot palet hanya yang tertulis di bawah (ditulis utuh agar terbaca pemindai Tailwind):
     * bg-white bg-transparent text-white border-white border-transparent. Kosong = ikuti aturan bawaan (lihat customLook()).
     */
    public const COLOR_CUSTOM = 'custom';
    public const CUSTOM_BG_FIXED = ['bg-white', 'bg-transparent'];
    public const CUSTOM_FG_FIXED = ['text-white'];
    public const CUSTOM_LINE_FIXED = ['border-white', 'border-transparent'];

    private const BASE = 'inline-flex items-center justify-center gap-2 border-2 font-bold transition-colors';

    /** Kebulatan sudut (rilis 103): nilai tersimpan => kelas (ditulis utuh agar terbaca Tailwind). Bawaan 'full' = pil, tampilan sebelum rilis ini. */
    public const RADIUS_DEFAULT = 'full';

    public const RADII = [
        'none' => 'rounded-none',
        'sm' => 'rounded-md',
        'md' => 'rounded-xl',
        'full' => 'rounded-full',
    ];

    /**
     * Efek kaca (rilis 127, `glass` = light | dark; kekaburan `glass_blur` = halus | sedang | kuat, kelasnya dari ElementStyle::GLASS_BLUR):
     * latar tembus pandang + blur, sama dengan efek kaca kartu. MENGGANTIKAN Gaya dan Warna (isi / garis / teks); bentuk, ukuran, ikon dan
     * aksi tetap. Teks putih, atau warna teks pilihan bila Warna = Palet. Tampak bila ada warna atau gambar di belakang tombol.
     * Kelas ditulis utuh agar terbaca pemindai Tailwind:
     * border-white/30 bg-white/15 border-white/10 bg-black/20 backdrop-saturate-150 hover:bg-white/25 hover:bg-black/30 text-white
     */
    public const GLASS = [
        'light' => 'border-white/30 bg-white/15 backdrop-saturate-150 hover:bg-white/25',
        'dark' => 'border-white/10 bg-black/20 backdrop-saturate-150 hover:bg-black/30',
    ];

    /** Ukuran XS memakai garis tepi 1px (bukan 2px) supaya pil kecil tetap ringkas. */
    private const BASE_XS = 'inline-flex items-center justify-center gap-1.5 border font-bold transition-colors';

    private const SIZE = [
        'xs' => 'px-3 py-1 text-[11px]',
        'sm' => 'px-4 py-2 text-xs',
        'md' => 'px-6 py-3 text-sm',
        'lg' => 'px-8 py-4 text-base',
    ];

    private const LOOK = [
        'solid' => [
            'foresty' => 'border-foresty bg-foresty text-forest-on hover:opacity-90',
            'coral' => 'border-coral bg-coral text-coral-on hover:opacity-90',
            'aurum' => 'border-aurum bg-aurum text-aurum-on hover:opacity-90',
            'charcoal' => 'border-charcoal bg-charcoal text-charcoal-on hover:opacity-90',
            'white' => 'border-white bg-white text-charcoal hover:opacity-90',
        ],
        'outline' => [
            'foresty' => 'border-foresty bg-transparent text-foresty hover:bg-foresty hover:text-forest-on',
            'coral' => 'border-coral bg-transparent text-coral hover:bg-coral hover:text-coral-on',
            'aurum' => 'border-aurum bg-transparent text-aurum hover:bg-aurum hover:text-aurum-on',
            'charcoal' => 'border-charcoal bg-transparent text-charcoal hover:bg-charcoal hover:text-charcoal-on',
            'white' => 'border-white bg-transparent text-white hover:bg-white hover:text-charcoal',
        ],
        'ghost' => [
            'foresty' => 'border-transparent bg-transparent text-foresty hover:bg-foresty/10',
            'coral' => 'border-transparent bg-transparent text-coral hover:bg-coral/10',
            'aurum' => 'border-transparent bg-transparent text-aurum hover:bg-aurum/10',
            'charcoal' => 'border-transparent bg-transparent text-charcoal hover:bg-charcoal/10',
            'white' => 'border-transparent bg-transparent text-white hover:bg-white/10',
        ],
    ];

    /** Tata letak baris tombol: [rata, bila ditumpuk di layar kecil]. */
    private const ROW = [
        'left' => ['justify-start', 'items-stretch sm:flex-row sm:items-center sm:justify-start'],
        'center' => ['justify-center', 'items-stretch sm:flex-row sm:items-center sm:justify-center'],
        'right' => ['justify-end', 'items-stretch sm:flex-row sm:items-center sm:justify-end'],
    ];

    /**
     * Kelas efek kaca satu tombol ('' bila mati / tak sah). $custom = warna palet tombol bila Warna = Palet (hanya teks yang dipakai).
     *
     * @param array{bg?:mixed,fg?:mixed,line?:mixed}|null $custom
     */
    public static function glass(mixed $glass, mixed $blur = null, ?array $custom = null): string
    {
        if (! is_string($glass) || ! isset(self::GLASS[$glass])) {
            return '';
        }
        $fg = $custom !== null ? self::paletteColor($custom['fg'] ?? null, 'text', self::CUSTOM_FG_FIXED) : '';
        $blurKey = is_string($blur) && isset(ElementStyle::GLASS_BLUR[$blur]) ? $blur : ElementStyle::GLASS_BLUR_DEFAULT;

        return self::GLASS[$glass] . ' ' . ($fg !== '' ? $fg : 'text-white') . ' ' . ElementStyle::GLASS_BLUR[$blurKey];
    }

    public static function radius(mixed $value): string
    {
        return self::RADII[is_string($value) && isset(self::RADII[$value]) ? $value : self::RADIUS_DEFAULT];
    }

    /**
     * @param array{bg?:mixed,fg?:mixed,line?:mixed}|null $custom  hanya dipakai bila $color = 'custom'
     * @param bool $interactive false = pil biasa (tanpa aksi): tanpa efek hover
     */
    public static function button(mixed $variant, mixed $color, mixed $size, bool $stacked = false, mixed $radius = null, ?array $custom = null, bool $interactive = true, mixed $glass = null, mixed $blur = null): string
    {
        $variant = in_array($variant, self::VARIANTS, true) ? $variant : 'solid';
        $size = in_array($size, self::SIZES, true) ? $size : 'md';
        $look = $color === self::COLOR_CUSTOM
            ? self::customLook($variant, $custom ?? [])
            : self::LOOK[$variant][in_array($color, self::COLORS, true) ? $color : 'foresty'];
        if (($g = self::glass($glass, $blur, $color === self::COLOR_CUSTOM ? $custom : null)) !== '') {
            $look = $g;
        }
        if (! $interactive) {
            $look = trim(preg_replace('/\s*\bhover:\S+/', '', $look) ?? $look);
        }
        $base = $size === 'xs' ? self::BASE_XS : self::BASE;

        // XS tidak pernah memenuhi lebar (pil), sekalipun barisnya "ditumpuk di layar kecil"
        return $base . ' ' . self::radius($radius) . ' ' . self::SIZE[$size] . ' ' . $look . ($stacked && $size !== 'xs' ? ' w-full sm:w-auto' : '');
    }

    /** Satu warna palet bila sah: salah satu $fixed, atau "{awalan}-{slot}" (nama lama dinormalkan); selain itu ''. */
    public static function paletteColor(mixed $value, string $prefix, array $fixed): string
    {
        if (! is_string($value) || $value === '') {
            return '';
        }
        if (in_array($value, $fixed, true)) {
            return $value;
        }
        if (str_starts_with($value, $prefix . '-') && class_exists(\App\Content\Palette::class) && ($slot = \App\Content\Palette::slotFor(substr($value, strlen($prefix) + 1))) !== null) {
            return $prefix . '-' . $slot;
        }

        return '';
    }

    /** "bg-forest" -> "border-forest" (dan padanan teks "text-forest" -> "border-forest"); '' bila bukan warna sah. */
    private static function lineFrom(string $class): string
    {
        $c = preg_replace('/^(bg|text)-/', 'border-', $class) ?? '';

        return self::paletteColor($c, 'border', self::CUSTOM_LINE_FIXED);
    }

    /**
     * Kelas warna "Kustom". solid: latar + teks (garis hanya bila dipilih, kalau tidak transparan);
     * outline: tanpa latar, garis = pilihan atau warna teks; ghost: hanya teks. Teks kosong = terbaca di atas latar (Palette::autoText) atau hijau palet.
     *
     * @param array{bg?:mixed,fg?:mixed,line?:mixed} $c
     */
    private static function customLook(string $variant, array $c): string
    {
        $bg = self::paletteColor($c['bg'] ?? null, 'bg', self::CUSTOM_BG_FIXED);
        $fg = self::paletteColor($c['fg'] ?? null, 'text', self::CUSTOM_FG_FIXED);
        $line = self::paletteColor($c['line'] ?? null, 'border', self::CUSTOM_LINE_FIXED);

        if ($variant === 'solid') {
            $bg = $bg !== '' ? $bg : 'bg-forest';
            $fg = $fg !== '' ? $fg : (class_exists(\App\Content\Palette::class) ? \App\Content\Palette::autoText($bg) : 'text-white');

            return ($line !== '' ? $line : 'border-transparent') . ' ' . $bg . ' ' . $fg . ' hover:opacity-90';
        }
        $fg = $fg !== '' ? $fg : 'text-forest';
        if ($variant === 'outline') {
            return ($line !== '' ? $line : (self::lineFrom($fg) ?: 'border-forest')) . ' bg-transparent ' . $fg . ' hover:opacity-80';
        }

        return 'border-transparent bg-transparent ' . $fg . ' hover:opacity-80';
    }

    /** $compact (rilis 124): semua tombol berukuran XS (deretan pil): jarak rapat dan tidak pernah ditumpuk di layar kecil. */
    public static function row(mixed $align, bool $stackMobile, bool $compact = false): string
    {
        $align = in_array($align, self::ALIGNS, true) ? $align : 'left';
        $stackMobile = $stackMobile && ! $compact;

        return 'flex flex-wrap ' . ($compact ? 'gap-2 ' : 'gap-3 ') . ($stackMobile ? 'flex-col ' . self::ROW[$align][1] : self::ROW[$align][0]);
    }
}
