<?php

namespace App\Editor;

/**
 * Bahan panel Kartu Builder (rilis 32), satu tempat untuk: kontrol tampilan kartu, kontrol kolom, jenis elemen yang bisa ditambah,
 * dan titik awal kartu. Bentuk data kartu (yang SUDAH ada, ditulis addCardItem() dan kawan-kawan di trait):
 *
 *   data.grid        {cols, margin_bottom}
 *   data.cards[]     {id, container{bg,glass,glass_blur,padding,border_width,border_style,border_color,radius,shadow,hover,align_y,url,url_label},
 *                     layout{type:"row", children[] kolom}}
 *   kolom            {id, type:"column", width (1..12 | "auto"), align (items-*: rata HORIZONTAL isi), valign (self-*, rilis 131: posisi vertikal kolom; kosong = ikuti kartu), children[] elemen}
 *   elemen           {id, type:"element", elementType, data{content, style}}   (panelnya: BlockRegistry::element($elementType))
 *   container.url    teks: "" | internal://page|article/{slug} | https://… | /jalur (pemilih: <x-editor.url-link>, rilis 39);
 *                    container.url_label = nama tujuan yang dipilih (hanya tampilan di panel)
 *
 * Pilihan diambil dari config('cms.design.*') yang SUDAH ada (card_paddings, card_bg_colors, border_*), supaya tampilan di panel baru
 * identik dengan editor lama.
 */
final class CardPanel
{
    /** Titik awal kartu (kunci = nama preset di trait: cardLayoutPresets()). */
    public const PRESETS = [
        'stack' => 'Tumpuk (1 kolom)',
        'icon-text' => 'Ikon + teks (2 kolom)',
        'document' => 'Dokumen (3 kolom)',
        'blank' => 'Kosong (tanpa kolom)',
    ];

    /** Rilis 67: gambar mini tiap templat di menu Tambah kartu = lebar relatif kolomnya (kosong = tanpa kolom), dan keterangan satu baris. */
    public const PRESET_SHAPES = [
        'stack' => [1],
        'icon-text' => [1, 3],
        'document' => [1, 2, 1],
        'blank' => [],
    ];

    public const PRESET_HINTS = [
        'stack' => 'Satu kolom, isi ditumpuk',
        'icon-text' => 'Ikon di kiri, teks di kanan',
        'document' => 'Tiga kolom: sisi, isi, sisi',
        'blank' => 'Tanpa kolom; susun sendiri',
    ];

    /** Lebar kolom yang ditawarkan; tersimpan sebagai angka, atau "auto". */
    public const WIDTHS = [1, 2, 3, 4, 6, 'auto'];

    /** Batas jumlah di satu tingkat (aksi server menolak lebih dari ini). */
    public const MAX_CARDS = 24;
    public const MAX_COLUMNS = 6;
    public const MAX_ELEMENTS = 20;

    /** [{value,label,...}]: config memakai "name"; kontrol segmented memakai "label". */
    public static function labelled(array $list): array
    {
        return array_map(fn ($o) => ['label' => $o['name'] ?? ($o['label'] ?? $o['value'])] + $o, array_values($list));
    }

    /** Pilihan berbentuk kotak mini (kunci = nilai tersimpan, [judul, kelas bentuk]): sama dengan BlockRegistry::shapes() untuk tombol. */
    public static function shapes(array $map): array
    {
        $out = [];
        foreach ($map as $value => [$title, $shape]) {
            $out[] = ['value' => $value, 'title' => $title, 'shape' => $shape];
        }

        return $out;
    }

    /** Kontrol tampilan SATU kartu. Key relatif terhadap data.cards.{i}.container. */
    public static function containerFields(): array
    {
        $d = fn (string $k) => config('cms.design.' . $k, []);

        return [
            // Rilis 101: kaca (tembus pandang + blur) menggantikan Warna Latar, jadi pemilih warna hanya tampil saat kaca mati
            Field::swatches('bg', 'Warna Latar', PaletteOptions::colors('card_bg_colors'), 'bg-white', 'bg', ['glass', '']),
            Field::segmented('glass', 'Efek Kaca', ['' => 'Mati', 'light' => 'Terang', 'dark' => 'Gelap'], ''),
            // Rilis 110: kekaburan kaca; tampil hanya saat kaca menyala. Halus = latar di belakang masih terbaca, Kuat = kabut
            Field::segmented('glass_blur', 'Kekaburan Kaca', ['halus' => 'Halus', 'sedang' => 'Sedang', 'kuat' => 'Kuat'], \App\Content\Blocks\ElementStyle::GLASS_BLUR_DEFAULT, ['glass', ['light', 'dark']]),
            Field::segmented('padding', 'Ruang Dalam', self::labelled($d('card_paddings')), 'p-2 md:p-4'),
            // Rilis 70: menimpa satu sumbu dari "Ruang Dalam"; "Ikuti" = tidak menimpa
            Field::segmented('pad_x', 'Ruang Samping', \App\Content\Blocks\BoxPadding::options('Ikuti'), ''),
            Field::segmented('pad_y', 'Ruang Atas-Bawah', \App\Content\Blocks\BoxPadding::options('Ikuti'), ''),
            // Rilis 127: sama dengan pilihan Sudut elemen Tombol (kotak bentuk mini, bukan teks); nilai tersimpan tetap kelas utuh
            Field::segmented('radius', 'Sudut', self::shapes(\App\Content\Blocks\ElementStyle::CARD_RADII), \App\Content\Blocks\ElementStyle::CARD_RADIUS_DEFAULT, null, ['compact' => true]),
            Field::segmented('border_width', 'Garis Tepi', self::labelled($d('border_widths')), 'border-0'),
            Field::segmented('border_style', 'Jenis Garis', self::labelled($d('border_styles')), 'border-solid'),
            Field::swatches('border_color', 'Warna Garis', PaletteOptions::colors('card_border_colors'), 'border-forest', 'preview'),
            Field::segmented('shadow', 'Bayangan', [
                'shadow-none' => 'Tanpa', 'shadow-sm' => 'Tipis', 'shadow-md' => 'Sedang', 'shadow-lg' => 'Tebal',
            ], 'shadow-sm'),
            Field::segmented('hover', 'Saat disorot', [
                '' => 'Diam', 'hover:-translate-y-1' => 'Naik', 'hover:shadow-lg' => 'Bayangan',
            ], 'hover:-translate-y-1'),
            Field::segmented('align_y', 'Rata Vertikal Kolom', self::labelled($d('alignments')), 'items-center'),
            Field::urlLink('url', 'Tautan seluruh kartu (opsional)'),
        ];
    }

    /** Kontrol SATU kolom. Key relatif terhadap data.cards.{i}.layout.children.{j}. */
    public static function columnFields(): array
    {
        return [
            Field::segmented('width', 'Lebar Relatif', array_map(fn ($w) => ['value' => $w, 'label' => $w === 'auto' ? 'Auto' : (string) $w], self::WIDTHS), 1),
            // Rilis 131: posisi VERTIKAL kolom (self-*, kosong = ikuti "Rata Vertikal Kolom" kartu) dipisah dari rata HORIZONTAL isi.
            // `align` lama (items-start/center/end/stretch pada pembungkus flex-col) sejak dulu mengatur isi secara horizontal; kuncinya tidak berubah, jadi data lama utuh.
            // Rilis 137: kedua kontrol berupa tombol ikon dengan tooltip (title), bukan tombol teks, supaya panel kolom tidak penuh.
            // Nilai tersimpan TIDAK berubah. "Auto" = Ikuti Kartu (nilai kosong); klik tombol yang menyala kembali ke bawaan.
            Field::glyphs('valign', 'Posisi Vertikal Kolom', [
                ['value' => '', 'glyph' => 'Auto', 'title' => 'Ikuti Kartu'],
                ['value' => 'self-start', 'icon' => 'col-top', 'title' => 'Atas'],
                ['value' => 'self-center', 'icon' => 'col-middle', 'title' => 'Tengah'],
                ['value' => 'self-end', 'icon' => 'col-bottom', 'title' => 'Bawah'],
                ['value' => 'self-stretch', 'icon' => 'col-stretch', 'title' => 'Sama Tinggi'],
            ], 'one', ''),
            Field::glyphs('align', 'Rata Horizontal Isi', [
                ['value' => 'items-start', 'icon' => 'content-left', 'title' => 'Kiri'],
                ['value' => 'items-center', 'icon' => 'content-center', 'title' => 'Tengah'],
                ['value' => 'items-end', 'icon' => 'content-right', 'title' => 'Kanan'],
                ['value' => 'items-stretch', 'icon' => 'content-stretch', 'title' => 'Selebar Kolom'],
            ], 'one', 'items-start'),
        ];
    }

    /** Kontrol blok (di luar daftar kartu). */
    public static function gridFields(array $marginOptions, string $marginDefault): array
    {
        return [
            Field::segmented('data.grid.cols', 'Kartu per Baris', [1 => '1', 2 => '2', 3 => '3', 4 => '4', 5 => '5', 6 => '6'], 1),
            Field::segmented('data.grid.margin_bottom', 'Jarak Bawah', $marginOptions, $marginDefault),
        ];
    }

    /**
     * Jenis elemen yang bisa ditambah ke kolom = elemen yang punya panel DAN nilai bawaan di registri.
     *
     * @return list<array{type:string,label:string,icon:string}>
     */
    public static function elementTypes(): array
    {
        $out = [];
        foreach (BlockRegistry::all() as $def) {
            if ($def->kind === 'element' && $def->defaults) {
                $out[] = ['type' => $def->type, 'label' => $def->label, 'icon' => $def->icon];
            }
        }

        return $out;
    }

    /** Label elemen untuk daftar di panel: jenis elemen → label (jenis tanpa panel tetap dapat label dari namanya). */
    public static function elementLabels(): array
    {
        $out = [];
        foreach (BlockRegistry::all() as $def) {
            if ($def->kind === 'element') {
                $out[$def->type] = ['label' => $def->label, 'icon' => $def->icon, 'panel' => true];
            }
        }

        return $out;
    }
}
