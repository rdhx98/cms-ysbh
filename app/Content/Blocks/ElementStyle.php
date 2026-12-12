<?php

namespace App\Content\Blocks;

/**
 * Gaya elemen Kartu Builder, rilis 69 (68+69). Murni, tanpa Laravel.
 *
 * Satu-satunya sumber untuk panel (BlockRegistry) dan renderer card-builder. Nilai dari browser TIDAK dicetak sebagai kelas:
 * setiap nilai dicocokkan ke daftar di bawah, sisanya jatuh ke bawaan. Semua kelas ditulis UTUH di berkas ini agar terbaca pemindai Tailwind.
 *
 * Teks (data.style):
 *   size            text-[11px] XS | text-[13px] S | text-[15px] M (bawaan) | text-[18px] L | text-[21px] XL | text-[28px] 2XL
 *                   | text-[36px] 3XL | text-[48px] 4XL | text-[64px] 5XL | text-[80px] 6XL (rilis 135, judul besar)
 *                   (nilai tersimpan tetap; kelas yang dicetak responsif untuk L dan seterusnya: lihat SIZE_CLASSES, rilis 72 dan 135)
 *   weight          font-normal (bawaan) | font-semibold | font-bold          (pilih SATU)
 *   effects         larik: "italic" | "underline" | "line-through"           (boleh digabung)
 *   text_transform  uppercase | lowercase | capitalize | normal-case (bawaan) (klik lagi = kembali ke normal-case)
 *   align           text-left | text-center | text-right | text-justify | "" (bawaan = ikuti kolom; klik lagi = kembali ke ikuti kolom). Bila dipilih,
 *                   elemen dibuat selebar kolom (w-full), kalau tidak, kotaknya selebar teks dan rata tidak terlihat.
 *   measure         (rilis 127) lebar maksimum teks: "" Penuh (bawaan = tampilan lama) | max-w-[75ch] Lebar | max-w-[60ch] Sedang | max-w-[45ch] Sempit.
 *                   Satuan ch = lebar huruf, jadi batasnya ikut ukuran teks. Rata tengah / kanan memberi mx-auto / ml-auto agar kotak batas ikut rata.
 *   tracking        (rilis 137) Jarak Huruf: tracking-tight Rapat | "" Normal (bawaan; tidak mencetak kelas) | tracking-wide Lebar | tracking-widest Sangat lebar.
 *                   Tidak berlaku untuk pill (pill punya tracking-widest sendiri).
 * Semua elemen: margin  mb-0 | mb-2 | mb-3 | mb-4 | mb-6 (panel); renderer juga menerima mb-1 mb-1.5 mb-5 mb-8 (data lama).
 * Garis pemisah (rilis 124, data.style): color border-{slot palet}|border-white|border-gray-200 | thick border-t|border-t-2|border-t-4 | line border-solid|border-dashed|border-dotted
 *                   opacity opacity-20|40|60|100 | width w-full|w-1/2|w-12 | top mt-0|mt-1|mt-2|mt-4 | margin (jarak bawah, seperti elemen lain). Tanpa konten.
 * Gambar (data.style): ratio auto|1/1|4/3|3/2|16/9, fit cover|contain, radius, shadow (bool, bawaan mati; rilis 100).
 *
 * Kelas yang harus terbaca pemindai Tailwind (ditulis utuh):
 * text-[11px] text-[13px] text-[15px] text-[18px] text-[21px] text-[28px] text-[16px] md:text-[18px] text-[18px] md:text-[21px] text-[22px] md:text-[28px] text-[36px] text-[48px] text-[64px] text-[80px]
 * text-[28px] md:text-[36px] leading-[1.2] text-[32px] md:text-[42px] lg:text-[48px] leading-[1.15] text-[38px] md:text-[52px] lg:text-[64px] leading-[1.1] text-[44px] md:text-[64px] lg:text-[80px] leading-[1.05]
 * font-normal font-semibold font-bold italic underline line-through
 * text-left text-center text-right text-justify w-full uppercase lowercase capitalize normal-case mb-0 mb-1 mb-1.5 mb-2 mb-3 mb-4 mb-5 mb-6 mb-8 aspect-square aspect-[4/3] aspect-[3/2] aspect-video
 * object-cover object-contain rounded-none rounded-lg rounded-2xl rounded-full w-full
 * max-w-[75ch] max-w-[60ch] max-w-[45ch] mx-auto ml-auto rounded-md rounded-xl rounded-3xl rounded-[14px] rounded-[18px] rounded-[28px]
 * tracking-tight tracking-wide tracking-widest
 * h-0 border-t border-t-2 border-t-4 border-solid border-dashed border-dotted border-white border-gray-200 opacity-20 opacity-40 opacity-60 opacity-100 w-1/2 w-12 mt-0 mt-1 mt-2 mt-4
 */
final class ElementStyle
{
    public const SIZE_DEFAULT = 'text-[15px]';

    /** Label panel; urutan = urutan tombol. */
    public const SIZES = [
        'text-[11px]' => 'XS',
        'text-[13px]' => 'S',
        'text-[15px]' => 'M',
        'text-[18px]' => 'L',
        'text-[21px]' => 'XL',
        'text-[28px]' => '2XL',
        'text-[36px]' => '3XL',
        'text-[48px]' => '4XL',
        'text-[64px]' => '5XL',
        'text-[80px]' => '6XL',
    ];

    /**
     * Kelas yang dicetak untuk tiap ukuran (rilis 72). Kunci = nilai tersimpan (tidak berubah, data lama aman).
     * XS, S, M tetap; L, XL, 2XL mengecil di HP dan penuh mulai md (768px); 3XL sampai 6XL (rilis 135) bertahap md dan lg. Ditulis utuh agar terbaca pemindai Tailwind.
     */
    public const SIZE_CLASSES = [
        'text-[11px]' => 'text-[11px]',
        'text-[13px]' => 'text-[13px]',
        'text-[15px]' => 'text-[15px]',
        'text-[18px]' => 'text-[16px] md:text-[18px]',
        'text-[21px]' => 'text-[18px] md:text-[21px]',
        'text-[28px]' => 'text-[22px] md:text-[28px]',
        // Rilis 135: judul besar. Mengecil bertahap di HP, tablet (md), dan penuh mulai lg (1024px); membawa tinggi baris rapat
        // (ukuran sebesar ini dengan tinggi baris 1,5 bawaan terlihat renggang). XS sampai 2XL tidak berubah.
        'text-[36px]' => 'text-[28px] md:text-[36px] leading-[1.2]',
        'text-[48px]' => 'text-[32px] md:text-[42px] lg:text-[48px] leading-[1.15]',
        'text-[64px]' => 'text-[38px] md:text-[52px] lg:text-[64px] leading-[1.1]',
        'text-[80px]' => 'text-[44px] md:text-[64px] lg:text-[80px] leading-[1.05]',
    ];

    public const WEIGHT_DEFAULT = 'font-normal';

    public const WEIGHTS = [
        'font-normal' => 'Normal',
        'font-semibold' => 'Semi',
        'font-bold' => 'Bold',
    ];

    /** nilai tersimpan => kelas. */
    public const EFFECTS = [
        'italic' => 'italic',
        'underline' => 'underline',
        'line-through' => 'line-through',
    ];

    /** Rata teks (rilis 71): nilai tersimpan => kelas. Kosong/tidak ada = tanpa kelas (ikuti kolom, tampilan lama). */
    public const ALIGNS = [
        'text-left' => 'text-left w-full',
        'text-center' => 'text-center w-full',
        'text-right' => 'text-right w-full',
        'text-justify' => 'text-justify w-full',
    ];

    /**
     * Lebar maksimum teks (rilis 127): nilai tersimpan => label panel. Kosong = penuh selebar kolom (tampilan sebelum rilis 127).
     * Satuan ch (lebar angka 0 pada huruf elemen itu), jadi batas ikut ukuran huruf: 75ch kira-kira 75 huruf per baris.
     */
    public const MEASURE_DEFAULT = '';

    public const MEASURES = [
        '' => 'Penuh',
        'max-w-[75ch]' => 'Lebar',
        'max-w-[60ch]' => 'Sedang',
        'max-w-[45ch]' => 'Sempit',
    ];

    /** Pendamping batas lebar menurut rata teks: tanpa ini kotak yang menyempit menempel di kiri walau teksnya rata tengah / kanan. */
    private const MEASURE_ALIGN = ['text-center' => 'mx-auto', 'text-right' => 'ml-auto'];

    /** Jarak huruf (rilis 137): nilai tersimpan => label panel. Kosong = normal (tidak mencetak kelas; teks lama tidak berubah). */
    public const TRACKING_DEFAULT = '';

    public const TRACKINGS = [
        'tracking-tight' => 'Rapat',
        '' => 'Normal',
        'tracking-wide' => 'Lebar',
        'tracking-widest' => 'Sangat lebar',
    ];

    /** Lebar teks bawaan untuk elemen Teks BARU (rilis 137): "Lebar". Elemen yang sudah ada dan data tanpa kunci ini tetap Penuh. */
    public const MEASURE_NEW = 'max-w-[75ch]';

    public const CASE_DEFAULT = 'normal-case';

    public const CASES = [
        'uppercase' => 'uppercase',
        'lowercase' => 'lowercase',
        'capitalize' => 'capitalize',
    ];

    /** Pilihan di panel ("Jarak Bawah"). */
    public const MARGINS = [
        'mb-0' => '0',
        'mb-2' => 'Kecil',
        'mb-3' => 'Standar',
        'mb-4' => 'Sedang',
        'mb-6' => 'Besar',
    ];

    /** Nilai yang tetap dihormati renderer (termasuk yang pernah tersimpan oleh panel lama). */
    private const MARGIN_OK = ['mb-0', 'mb-1', 'mb-1.5', 'mb-2', 'mb-3', 'mb-4', 'mb-5', 'mb-6', 'mb-8'];

    public const MARGIN_TEXT = 'mb-2';
    public const MARGIN_OTHER = 'mb-3';

    /**
     * Efek kaca pada kartu (rilis 101): latar tembus pandang + blur ala iOS ("frosted glass") dengan garis tepi tipis di dalam (ring-inset,
     * jadi tidak mengubah ukuran dan tidak bentrok dengan "Garis Tepi"). Menggantikan "Warna Latar" kartu. Hanya dua nilai yang dikenal;
     * kelas ditulis utuh agar terbaca Tailwind. Tampak bila ada warna atau gambar di belakang kartu.
     *
     * Rilis 110: kekaburan dipisah (`container.glass_blur`): halus 4px, sedang 8px (bawaan), kuat 24px (satu-satunya nilai sebelum rilis 110).
     * Blur 24px melumatkan garis tipis di belakang kartu (mis. sinar Hiasan latar) menjadi kabut, sehingga kartu tampak tidak tembus pandang.
     * Tailwind v4: backdrop-blur-xs = 4px, -sm = 8px, -xl = 24px.
     */
    public const GLASS = [
        'light' => 'bg-white/15 backdrop-saturate-150 ring-1 ring-inset ring-white/30',
        'dark' => 'bg-black/20 backdrop-saturate-150 ring-1 ring-inset ring-white/10',
    ];

    public const GLASS_BLUR = [
        'halus' => 'backdrop-blur-xs',
        'sedang' => 'backdrop-blur-sm',
        'kuat' => 'backdrop-blur-xl',
    ];

    public const GLASS_BLUR_DEFAULT = 'sedang';

    /** Garis pemisah (rilis 124): nilai tersimpan => label panel. Kelas ditulis utuh agar terbaca pemindai Tailwind. */
    public const DIVIDER_THICK = ['border-t' => '1 px', 'border-t-2' => '2 px', 'border-t-4' => '4 px'];
    public const DIVIDER_LINE = ['border-solid' => 'Lurus', 'border-dashed' => 'Putus-putus', 'border-dotted' => 'Titik'];
    public const DIVIDER_OPACITY = ['opacity-20' => '20%', 'opacity-40' => '40%', 'opacity-60' => '60%', 'opacity-100' => '100%'];
    public const DIVIDER_WIDTH = ['w-full' => 'Penuh', 'w-1/2' => 'Setengah', 'w-12' => 'Pendek'];
    public const DIVIDER_TOP = ['mt-0' => '0', 'mt-1' => 'Rapat', 'mt-2' => 'Kecil', 'mt-4' => 'Sedang'];
    public const DIVIDER_FIXED_COLORS = ['border-white', 'border-gray-200'];
    public const DIVIDER_COLOR_DEFAULT = 'border-forest';
    public const DIVIDER_DEFAULTS = ['color' => 'border-forest', 'thick' => 'border-t', 'line' => 'border-solid', 'opacity' => 'opacity-20', 'width' => 'w-full', 'top' => 'mt-1', 'margin' => 'mb-3'];

    public const RATIO_DEFAULT = 'auto';

    public const RATIOS = [
        'auto' => 'Asli',
        '1/1' => '1:1',
        '4/3' => '4:3',
        '3/2' => '3:2',
        '16/9' => '16:9',
    ];

    private const RATIO_CLASS = [
        'auto' => '',
        '1/1' => 'aspect-square',
        '4/3' => 'aspect-[4/3]',
        '3/2' => 'aspect-[3/2]',
        '16/9' => 'aspect-video',
    ];

    /**
     * Foto Profil (rilis 130): rasio bingkai, isi bingkai, posisi fokus, warna latar bingkai.
     * Tanpa kunci baru di data = tampilan lama persis (persegi, object-cover, tengah, tanpa latar).
     */
    public const AVATAR_RATIO_DEFAULT = '1/1';

    public const AVATAR_RATIOS = [
        '1/1' => '1:1',
        '4/5' => '4:5',
        '3/4' => '3:4',
        '2/3' => '2:3',
        '4/3' => '4:3',
        '3/2' => '3:2',
        '16/9' => '16:9',
    ];

    private const AVATAR_RATIO_CLASS = [
        '1/1' => 'aspect-square',
        '4/5' => 'aspect-[4/5]',
        '3/4' => 'aspect-[3/4]',
        '2/3' => 'aspect-[2/3]',
        '4/3' => 'aspect-[4/3]',
        '3/2' => 'aspect-[3/2]',
        '16/9' => 'aspect-video',
    ];

    /** Nilai Ukuran yang dikenal => kelas LEBAR saja (dipakai bila rasio bukan 1:1; tingginya mengikuti rasio). */
    public const AVATAR_WIDTHS = [
        'w-10 h-10 md:w-12 md:h-12' => 'w-10 md:w-12',
        'w-16 h-16 md:w-20 md:h-20' => 'w-16 md:w-20',
        'w-24 h-24 md:w-32 md:h-32' => 'w-24 md:w-32',
        'w-32 h-32 md:w-48 md:h-48' => 'w-32 md:w-48',
        'w-full' => 'w-full',
    ];

    public const AVATAR_SIZE_DEFAULT = 'w-16 h-16 md:w-20 md:h-20';

    public const AVATAR_POSITION_DEFAULT = 'center';

    public const AVATAR_POSITIONS = [
        'center' => 'Tengah',
        'top' => 'Atas',
        'bottom' => 'Bawah',
        'left' => 'Kiri',
        'right' => 'Kanan',
    ];

    private const AVATAR_POSITION_CLASS = [
        'center' => '',
        'top' => 'object-top',
        'bottom' => 'object-bottom',
        'left' => 'object-left',
        'right' => 'object-right',
    ];

    public const AVATAR_BG_DEFAULT = 'bg-transparent';

    /** Bentuk pengganti Lingkaran saat bingkai bukan persegi (lingkaran pada bingkai persegi panjang = lonjong). */
    public const AVATAR_RADIUS_NON_SQUARE = 'rounded-[20px]';

    public const FIT_DEFAULT = 'cover';

    public const FITS = [
        'cover' => 'Penuhi',
        'contain' => 'Muat',
    ];

    private const FIT_CLASS = ['cover' => 'object-cover', 'contain' => 'object-contain'];

    /**
     * Sudut KARTU (container.radius, rilis 127): pilihan panel = pilihan sudut tombol (empat langkah). Nilai tersimpan tetap kelas utuh, jadi
     * data lama (rounded-none, rounded-[14px], rounded-[28px]) langsung cocok. [label, bentuk mini di panel (kelas untuk kotak 16px)].
     */
    public const CARD_RADIUS_DEFAULT = 'rounded-[14px]';

    public const CARD_RADII = [
        'rounded-none' => ['Siku', 'rounded-none'],
        'rounded-[14px]' => ['Agak Bulat', 'rounded-md'],
        'rounded-[28px]' => ['Bulat', 'rounded-xl'],
        'rounded-full' => ['Pil', 'rounded-full'],
    ];

    public const RADIUS_DEFAULT = 'rounded-lg';

    public const RADII = [
        'rounded-none' => 'Siku',
        'rounded-lg' => 'Agak Bulat',
        'rounded-2xl' => 'Bulat',
        'rounded-full' => 'Lingkaran',
    ];

    /**
     * Kelas gaya teks (bukan pill): ukuran, ketebalan, efek, huruf. Urutan tetap supaya keluaran stabil.
     *
     * @param array<mixed> $style
     */
    /**
     * Kelas efek kaca untuk `container.glass` ('light' | 'dark'); nilai lain atau kosong = '' (kartu memakai Warna Latar biasa).
     * $blur = `container.glass_blur` ('halus' | 'sedang' | 'kuat'); kosong / tak dikenal = bawaan 'sedang'.
     */
    public static function glass(mixed $value, mixed $blur = null): string
    {
        $base = is_string($value) ? (self::GLASS[$value] ?? '') : '';
        if ($base === '') {
            return '';
        }
        $blurClass = self::GLASS_BLUR[is_string($blur) && isset(self::GLASS_BLUR[$blur]) ? $blur : self::GLASS_BLUR_DEFAULT];

        return $base . ' ' . $blurClass;
    }

    /**
     * Kelas sudut kartu untuk renderer. Nilai dari panel dikenali; nilai lama yang pernah dipasang lewat config (rounded-md, rounded-[18px], ...)
     * tetap dihormati selama berbentuk kelas sudut Tailwind yang wajar, supaya kartu lama tidak berubah. Selain itu: $fallback.
     */
    public static function cardRadius(mixed $value, string $fallback = 'rounded-[18px]'): string
    {
        if (is_string($value) && preg_match('/^rounded-(?:none|sm|md|lg|xl|2xl|3xl|full|\[\d{1,3}px\])$/D', $value) === 1) {
            return $value;
        }

        return $fallback;
    }

    /** Kelas lebar maksimum teks (+ mx-auto / ml-auto menurut rata teks); '' bila Penuh atau nilainya tidak sah. */
    public static function measure(array $style): string
    {
        $m = $style['measure'] ?? null;
        if (! is_string($m) || $m === '' || ! isset(self::MEASURES[$m])) {
            return '';
        }
        $align = is_string($style['align'] ?? null) ? (self::MEASURE_ALIGN[$style['align']] ?? '') : '';

        return trim($m . ' ' . $align);
    }

    /** Kelas jarak huruf (rilis 137); '' bila Normal / kosong / tidak sah. */
    public static function tracking(mixed $value): string
    {
        return is_string($value) && $value !== '' && isset(self::TRACKINGS[$value]) ? $value : '';
    }

    public static function textClasses(array $style): string
    {
        $size = self::pick($style['size'] ?? null, array_keys(self::SIZES), self::SIZE_DEFAULT);
        $weight = self::pick($style['weight'] ?? null, array_keys(self::WEIGHTS), self::WEIGHT_DEFAULT);
        $classes = [self::SIZE_CLASSES[$size], $weight];
        foreach (self::effects($style['effects'] ?? null) as $e) {
            $classes[] = self::EFFECTS[$e];
        }
        $classes[] = self::transform($style['text_transform'] ?? null);
        if (($a = self::align($style['align'] ?? null)) !== '') {
            $classes[] = $a;
        }
        if (($m = self::measure($style)) !== '') {
            $classes[] = $m;
        }
        if (($t = self::tracking($style['tracking'] ?? null)) !== '') {
            $classes[] = $t;
        }

        return implode(' ', $classes);
    }

    /**
     * Efek sah (urutan baku, tanpa duplikat). Larik, atau (data aneh) teks tunggal.
     *
     * @return list<string>
     */
    public static function effects(mixed $value): array
    {
        $list = is_array($value) ? $value : (is_string($value) && $value !== '' ? [$value] : []);
        $out = [];
        foreach (array_keys(self::EFFECTS) as $e) {
            if (in_array($e, $list, true)) {
                $out[] = $e;
            }
        }

        return $out;
    }

    /** Kelas rata teks (termasuk w-full) atau '' bila kosong/tidak sah. */
    public static function align(mixed $value): string
    {
        return is_string($value) ? (self::ALIGNS[$value] ?? '') : '';
    }

    public static function transform(mixed $value): string
    {
        return is_string($value) && isset(self::CASES[$value]) ? self::CASES[$value] : self::CASE_DEFAULT;
    }

    /** Jarak bawah: nilai sah atau bawaan jenis elemen ($text = true untuk teks). */
    public static function margin(mixed $value, bool $text = false): string
    {
        return self::pick($value, self::MARGIN_OK, $text ? self::MARGIN_TEXT : self::MARGIN_OTHER);
    }

    /**
     * Kelas elemen Garis pemisah (rilis 124). Nilai di luar daftar jatuh ke bawaan; warna = slot palet (nama lama dinormalkan) atau DIVIDER_FIXED_COLORS.
     * Garis digambar sebagai batas atas kotak setinggi nol (h-0), jadi gaya putus-putus/titik dan ketebalan memakai properti garis tepi biasa.
     *
     * @param array<mixed> $style
     */
    public static function divider(array $style): string
    {
        $color = $style['color'] ?? null;
        if (! (is_string($color) && in_array($color, self::DIVIDER_FIXED_COLORS, true))) {
            $slot = is_string($color) && str_starts_with($color, 'border-') && class_exists(\App\Content\Palette::class) ? \App\Content\Palette::slotFor(substr($color, 7)) : null;
            $color = $slot !== null ? 'border-' . $slot : self::DIVIDER_COLOR_DEFAULT;
        }

        return implode(' ', [
            'h-0',
            self::pick($style['width'] ?? null, array_keys(self::DIVIDER_WIDTH), self::DIVIDER_DEFAULTS['width']),
            self::pick($style['top'] ?? null, array_keys(self::DIVIDER_TOP), self::DIVIDER_DEFAULTS['top']),
            self::margin($style['margin'] ?? null),
            self::pick($style['thick'] ?? null, array_keys(self::DIVIDER_THICK), self::DIVIDER_DEFAULTS['thick']),
            self::pick($style['line'] ?? null, array_keys(self::DIVIDER_LINE), self::DIVIDER_DEFAULTS['line']),
            $color,
            self::pick($style['opacity'] ?? null, array_keys(self::DIVIDER_OPACITY), self::DIVIDER_DEFAULTS['opacity']),
        ]);
    }

    /**
     * Kelas gambar elemen Gambar.
     *
     * @param array<mixed> $style
     * @return array{wrap:string,margin:string,img:string,ratio:string}  wrap = kotak gambar (sudut, rasio), margin = jarak bawah untuk <figure>, img = kelas <img>
     */
    public static function image(array $style): array
    {
        $ratio = self::pick($style['ratio'] ?? null, array_keys(self::RATIOS), self::RATIO_DEFAULT);
        $fit = self::pick($style['fit'] ?? null, array_keys(self::FITS), self::FIT_DEFAULT);
        $radius = self::pick($style['radius'] ?? null, array_keys(self::RADII), self::RADIUS_DEFAULT);
        $margin = self::margin($style['margin'] ?? null);
        $box = self::RATIO_CLASS[$ratio];

        // rasio "asli": gambar mengikuti ukuran aslinya (h-auto); selain itu kotak berrasio dan gambar mengisinya
        $img = $ratio === 'auto'
            ? 'block h-auto w-full ' . $radius
            : 'block h-full w-full ' . self::FIT_CLASS[$fit] . ' ' . $radius;

        // Rilis 100: bayangan opsional (bawaan mati). Dipasang di PEMBUNGKUS, bukan <img>: pembungkus ber-overflow-hidden memotong bayangan di dalamnya.
        $shadow = LayoutStyle::imageShadow($style['shadow'] ?? null, false);

        return [
            'wrap' => implode(' ', array_filter(['w-full overflow-hidden', $radius, $box, $shadow], fn ($c) => $c !== '')),
            'margin' => $margin,
            'img' => $img,
            'ratio' => $ratio,
        ];
    }

    /**
     * Kelas <img> Foto Profil (rilis 130).
     *  - rasio 1:1 (bawaan): `Ukuran` dipakai apa adanya (w-* h-*), persis tampilan lama;
     *  - rasio lain: hanya LEBAR dari `Ukuran` (h-* dibuang), tinggi = aspect-[rasio]; Lingkaran turun jadi Agak Bulat (datanya tidak diubah);
     *  - isi bingkai: cover (potong, bisa digeser lewat posisi fokus) atau contain (seluruh foto; latar bingkai dari palet).
     *
     * @param array<mixed> $style
     * @return array{img:string,ratio:string,fit:string,position:string}
     */
    public static function avatar(array $style): array
    {
        $ratio = self::pick($style['ratio'] ?? null, array_keys(self::AVATAR_RATIOS), self::AVATAR_RATIO_DEFAULT);
        $fit = self::pick($style['fit'] ?? null, array_keys(self::FITS), self::FIT_DEFAULT);
        $position = self::pick($style['position'] ?? null, array_keys(self::AVATAR_POSITIONS), self::AVATAR_POSITION_DEFAULT);

        $size = self::classes($style['size'] ?? null, self::AVATAR_SIZE_DEFAULT);
        if ($ratio !== '1/1') {
            $size = self::AVATAR_WIDTHS[$size] ?? self::widthOnly($size);
        }

        $radius = self::classes($style['radius'] ?? null, 'rounded-full');
        if ($ratio !== '1/1' && $radius === 'rounded-full') {
            $radius = self::AVATAR_RADIUS_NON_SQUARE;
        }

        $bg = '';
        if ($fit === 'contain') {
            $c = $style['frame_bg'] ?? null;
            $bg = is_string($c) && preg_match('/^bg-[a-z0-9-]+$/i', $c) === 1 && $c !== self::AVATAR_BG_DEFAULT ? $c : '';
        }

        $img = implode(' ', array_filter([
            self::FIT_CLASS[$fit],
            $fit === 'cover' ? self::AVATAR_POSITION_CLASS[$position] : '',
            self::AVATAR_RATIO_CLASS[$ratio],
            'shadow-sm',
            $size,
            $radius,
            self::classes($style['border'] ?? null, 'border-0'),
            self::classes($style['border_color'] ?? null, 'border-transparent'),
            $bg,
        ], fn ($c) => $c !== ''));

        return ['img' => $img, 'ratio' => $ratio, 'fit' => $fit, 'position' => $position];
    }

    /** Hanya kelas Tailwind polos (huruf, angka, : [ ] / . - # %) dipisah spasi; selain itu pakai bawaan. */
    private static function classes(mixed $value, string $default): string
    {
        $v = is_string($value) ? trim(preg_replace('/\s+/', ' ', $value) ?? '') : '';

        return $v !== '' && preg_match('/^[A-Za-z0-9:\[\]\/.%#_-]+(?: [A-Za-z0-9:\[\]\/.%#_-]+)*$/', $v) === 1 ? $v : $default;
    }

    /** Buang kelas tinggi (h-*, md:h-*, ...) dari nilai Ukuran; kosong = lebar bawaan. */
    private static function widthOnly(string $size): string
    {
        $keep = array_filter(explode(' ', $size), fn ($t) => $t !== '' && preg_match('/^(?:[a-z0-9]+:)*(?:min-|max-)?h-/', $t) !== 1);

        return $keep === [] ? self::AVATAR_WIDTHS[self::AVATAR_SIZE_DEFAULT] : implode(' ', $keep);
    }

    /** @param list<string> $allowed */
    private static function pick(mixed $value, array $allowed, string $default): string
    {
        return is_string($value) && in_array($value, $allowed, true) ? $value : $default;
    }
}
