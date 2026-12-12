<?php

namespace App\Editor;

use App\Content\Blocks\BlockSanitizer;
use App\Content\Blocks\BoxPadding;
use App\Content\Blocks\ButtonStyle;
use App\Content\Blocks\ElementStyle;
use App\Content\Blocks\LayoutStyle;
use App\Content\Blocks\SectionOrnament;
use App\Content\Blocks\StepStyle;
use App\Content\Blocks\Spacing;

/**
 * Registri tipe blok/elemen: satu-satunya tempat yang menyatakan "properti apa saja yang bisa diubah,
 * pilihannya apa, dan bentuknya di data". Menggambarkan data yang SUDAH ADA (content.{id}.data.*),
 * bukan format baru, sehingga halaman lama tetap terbaca.
 *
 * Inspektur (<x-editor.inspector>) dan audit konsistensi (tests/registry-audit.php) membaca dari sini.
 */
final class BlockRegistry
{
    /** Nilai orientasi Grup Langkah yang berarti horizontal (rilis 77: 'horizontal'; dua nilai lama tetap dikenali). */
    private const STEP_HORIZONTAL = ['horizontal', 'horizontal-top', 'horizontal-bottom'];

    /** @var array<string, BlockType>|null */
    private static ?array $all = null;

    /** @return array<string, BlockType> dikunci oleh panelKey() */
    public static function all(): array
    {
        return self::$all ??= self::build();
    }

    /** "section_divider" dan "section-divider" dianggap tipe yang sama. */
    public static function canonical(string $type): string
    {
        return str_replace('_', '-', strtolower($type));
    }

    public static function block(string $type): ?BlockType
    {
        return self::all()['block:' . self::canonical($type)] ?? null;
    }

    public static function element(string $type): ?BlockType
    {
        return self::all()['element:' . $type] ?? null;
    }

    public static function reset(): void
    {
        self::$all = null;
    }

    // ------------------------------------------------------------------ opsi bersama

    /** value => label  ->  [['value'=>..,'label'=>..], ...] untuk kontrol segmented */
    private static function opts(array $map): array
    {
        $out = [];
        foreach ($map as $value => $label) {
            $out[] = ['value' => $value, 'label' => $label];
        }

        return $out;
    }

    private static function marginBottom(): array
    {
        return array_map(
            fn ($m) => ['value' => $m['value'], 'label' => $m['label'] ?? ($m['name'] ?? $m['value'])],
            config('cms.design.margin_bottom', []),
        );
    }

    /** Rilis 69: "Jarak Bawah" standar untuk SETIAP elemen kartu (key data.style.margin; tiap elemen mengatur sendiri). */
    /** Satu tombol baru (blok Tombol dan elemen Tombol di kartu memakai bentuk yang sama). Rilis 102: aksi Tautan / Salin teks. */
    private static function buttonItem(): array
    {
        return [
            'id' => '@id',
            'label' => '@locales', // kosong: tombol tanpa teks tidak dirender di halaman publik (tidak ada isi palsu)
            'link' => ['kind' => 'url', 'ref' => '', 'ref_label' => '', 'media_id' => null, 'url' => '', 'new_tab' => false],
            'variant' => 'solid', 'color' => 'foresty', 'size' => 'md', 'icon' => '', 'icon_position' => 'left',
            // urutan sama dengan keluaran BlockSanitizer::buttonBuilder (kunci rilis 102 ditulis terakhir)
            'action' => 'link',
            'copy_text' => '',
            'copied_label' => '@locales',
            'radius' => ButtonStyle::RADIUS_DEFAULT,
            // Rilis 124: warna Kustom dari palet (dipakai bila color = custom); kosong = aturan bawaan
            'bg' => '',
            'fg' => '',
            'line' => '',
            // Rilis 127: efek kaca (kosong = mati) dan kekaburannya
            'glass' => '',
            'glass_blur' => ElementStyle::GLASS_BLUR_DEFAULT,
        ];
    }

    /** Rilis 121: kontrol SATU lapis hiasan tambahan (kunci relatif terhadap item; sama dengan kontrol lapis dasar tanpa awalan orn_). */
    private static function ornamentLayerFields(): array
    {
        $colors = \App\Editor\PaletteOptions::colors('eyebrow_colors');
        $d = SectionOrnament::DEFAULTS;

        return [
            // Rilis 127: nama lapis (opsional) untuk judul baris daftar; kosong = nama berkas SVG
            Field::text('name', 'Nama lapis (opsional; kosong = nama berkas)', ['placeholder' => 'mis. Awan belakang', 'maxlength' => SectionOrnament::NAME_MAX]),
            Field::media('svg', 'Berkas SVG', 'svg', null, 'Pilih SVG dari File Manager'),
            Field::segmented('x', 'Posisi Horizontal (pada "Selebar seksi": sisi yang dipertahankan di layar sempit)', self::opts(SectionOrnament::X), $d['x']),
            Field::segmented('y', 'Posisi Vertikal', self::opts(SectionOrnament::Y), $d['y']),
            Field::segmented('edge', 'Terhadap Tepi Seksi', self::opts(SectionOrnament::EDGE), $d['edge']),
            Field::segmented('anchor', 'Patokan Pinggir', self::opts(SectionOrnament::ANCHOR), $d['anchor']),
            Field::segmented('size', 'Ukuran', self::opts(SectionOrnament::SIZE), $d['size']),
            Field::segmented('motion', 'Gerak', self::opts(SectionOrnament::MOTION), $d['motion']),
            Field::segmented('color', 'Warna', self::opts(SectionOrnament::COLOR), $d['color']),
            Field::swatches('c1', 'Warna 1', $colors, $d['c1'], 'hex', ['color', ['satu', 'dua']]),
            Field::swatches('c2', 'Warna 2', $colors, $d['c2'], 'hex', ['color', 'dua']),
            Field::segmented('opacity', 'Kepekatan', array_map(fn (int $o) => ['value' => $o, 'label' => $o . '%'], SectionOrnament::OPACITY), $d['opacity']),
            // Rilis 123: titik putar (hanya berarti bila lapis berputar). Kustom = % lebar / tinggi GAMBAR, mis. pusat matahari.
            Field::segmented('pivot', 'Titik Putar', self::opts(SectionOrnament::PIVOT), $d['pivot'], ['motion', ['putar-pelan', 'putar']]),
            Field::text('px', 'Titik putar: X (% dari lebar gambar, 0-100)', ['type' => 'number', 'max' => 100, 'step' => 0.1], ['pivot', 'kustom'])->withAnd(['motion', ['putar-pelan', 'putar']]),
            Field::text('py', 'Titik putar: Y (% dari tinggi gambar, 0-100)', ['type' => 'number', 'max' => 100, 'step' => 0.1], ['pivot', 'kustom'])->withAnd(['motion', ['putar-pelan', 'putar']]),
        ];
    }

    /** Nilai satu lapis baru: bawaan penyaring, tanpa berkas. */
    private static function ornamentLayerDefaults(): array
    {
        return ['name' => '', 'svg' => ['media_id' => null, 'url' => '']] + SectionOrnament::DEFAULTS;
    }

    private static function buttonRepeater(): Field
    {
        $link = ['action', 'link'];
        $copy = ['action', 'copy'];

        return Field::repeater('data.buttons', 'Tombol', [
            Field::i18n('label', 'Teks Tombol', false, 3, null, BlockSanitizer::BUTTON_LABEL_MAX),
            Field::segmented('action', 'Aksi', ['link' => 'Tautan', 'copy' => 'Salin teks', 'none' => 'Tanpa aksi (pil)'], 'link'),
            Field::link('link', 'Tautan', $link),
            Field::toggle('link.new_tab', 'Buka di tab baru', $link),
            Field::text('copy_text', 'Teks yang disalin (mis. nomor rekening)', ['placeholder' => 'mis. 1234567890', 'maxlength' => 200], $copy),
            Field::i18n('copied_label', 'Teks setelah disalin (kosong = "Tersalin ✓")', when: $copy),
            Field::segmented('variant', 'Gaya', ['solid' => 'Isi', 'outline' => 'Garis', 'ghost' => 'Teks'], 'solid'),
            Field::segmented('color', 'Warna', [
                self::dot('foresty', 'Foresty', 'bg-foresty'),
                self::dot('coral', 'Coral', 'bg-coral'),
                self::dot('aurum', 'Aurum', 'bg-aurum'),
                self::dot('charcoal', 'Charcoal', 'bg-charcoal'),
                self::dot('white', 'Putih', 'bg-white', true),
                self::dot('custom', 'Palet (pilih sendiri)', 'bg-gradient-to-r from-white to-charcoal', true), // palette-audit: abaikan (penanda pilihan Kustom, bukan warna)
            ], 'foresty'),
            // Rilis 124: warna dari palet; tampil hanya bila Warna = Palet. Latar hanya untuk gaya Isi, garis untuk gaya Isi dan Garis.
            Field::swatches('bg', 'Warna Latar', \App\Editor\PaletteOptions::colors('card_bg_colors'), '', 'bg', ['color', 'custom'])->withAnd(['variant', 'solid']),
            Field::swatches('fg', 'Warna Teks', \App\Editor\PaletteOptions::colors('text_colors'), '', 'text', ['color', 'custom']),
            Field::swatches('line', 'Warna Garis (kosong = ikut warna teks pada gaya Garis, tanpa garis pada gaya Isi)', \App\Editor\PaletteOptions::colors('card_border_colors'), '', 'preview', ['color', 'custom'])->withAnd(['variant', ['solid', 'outline']]),
            Field::segmented('size', 'Ukuran', ['xs' => 'XS', 'sm' => 'S', 'md' => 'M', 'lg' => 'L'], 'md'),
            // Rilis 103: kebulatan sudut (Siku / Agak bulat / Bulat / Pil); bawaan Pil = tampilan lama
            Field::segmented('radius', 'Sudut', self::shapes([
                'none' => ['Siku', 'rounded-none'],
                'sm' => ['Agak Bulat', 'rounded-md'],
                'md' => ['Bulat', 'rounded-xl'],
                'full' => ['Pil', 'rounded-full'],
            ]), ButtonStyle::RADIUS_DEFAULT, null, ['compact' => true]),
            // Rilis 127: kaca buram seperti kartu. Bila menyala, menggantikan Gaya dan Warna di atas (teks putih, atau Warna Teks bila Warna = Palet)
            Field::segmented('glass', 'Efek Kaca (menggantikan Gaya dan Warna)', ['' => 'Mati', 'light' => 'Terang', 'dark' => 'Gelap'], ''),
            Field::segmented('glass_blur', 'Kekaburan Kaca', ['halus' => 'Halus', 'sedang' => 'Sedang', 'kuat' => 'Kuat'], ElementStyle::GLASS_BLUR_DEFAULT, ['glass', ['light', 'dark']]),
            Field::icon('icon', 'Ikon (opsional)', '', true),
            Field::segmented('icon_position', 'Posisi ikon', ['left' => 'Kiri', 'right' => 'Kanan'], 'left', ['icon', true]),
        ], self::buttonItem(), 12, 'tombol');
    }

    private static function elementMargin(bool $text = false): Field
    {
        return Field::segmented('data.style.margin', 'Jarak Bawah', ElementStyle::MARGINS, $text ? ElementStyle::MARGIN_TEXT : ElementStyle::MARGIN_OTHER);
    }

    private static function dot(string $value, string $title, string $dot, bool $ring = false): array
    {
        return ['value' => $value, 'title' => $title, 'dot' => $dot, 'dot_ring' => $ring];
    }

    private static function sizeSquares(array $map): array
    {
        $out = [];
        foreach ($map as $value => [$title, $square]) {
            $out[] = ['value' => $value, 'title' => $title, 'square' => $square];
        }
        return $out;
    }

    private static function shapes(array $map): array
    {
        $out = [];
        foreach ($map as $value => [$title, $shape]) {
            $out[] = ['value' => $value, 'title' => $title, 'shape' => $shape];
        }
        return $out;
    }

    // ------------------------------------------------------------------ definisi

    private static function build(): array
    {
        $isPill = ['data.style.is_pill', true];
        $notPill = ['data.style.is_pill', false];

        $defs = [
            // ========================= BLOK =========================
            new BlockType('heading', 'Judul', 'heading', 'block', [
                Field::rich('data.text', 'Teks Judul', align: true),
                Field::segmented('data.level', 'Level', ['h1' => 'H1', 'h2' => 'H2', 'h3' => 'H3'], 'h2'),
                // Rilis 106: jarak antar baris Judul yang membungkus (dicetak pembungkus blok, lihat LineHeight)
                Field::segmented('data.line_height', 'Jarak Antar Baris', \App\Content\Blocks\LineHeight::OPTIONS, \App\Content\Blocks\LineHeight::DEFAULT),
                // Rilis 129: Lebar Teks (dicetak pembungkus blok, lihat TextMeasure); Penuh = tampilan lama
                Field::segmented('data.measure', 'Lebar Teks', \App\Content\Blocks\ElementStyle::MEASURES, ''),
                Field::segmented('data.measure_pos', 'Posisi Kotak Teks', \App\Content\Blocks\TextMeasure::POSITIONS, '', ['data.measure', ['max-w-[75ch]', 'max-w-[60ch]', 'max-w-[45ch]']]),
                Field::segmented('data.margin_bottom', 'Jarak Bawah', self::marginBottom(), 'mb-4 md:mb-6'),
            ]),

            new BlockType('paragraph', 'Paragraf', 'text-align-start', 'block', [
                Field::rich('data.text', 'Paragraf', multi: true),
                // Rilis 129: Lebar Teks (dicetak pembungkus blok, lihat TextMeasure); Penuh = tampilan lama
                Field::segmented('data.measure', 'Lebar Teks', \App\Content\Blocks\ElementStyle::MEASURES, ''),
                Field::segmented('data.measure_pos', 'Posisi Kotak Teks', \App\Content\Blocks\TextMeasure::POSITIONS, '', ['data.measure', ['max-w-[75ch]', 'max-w-[60ch]', 'max-w-[45ch]']]),
                Field::segmented('data.margin_bottom', 'Jarak Bawah', self::marginBottom(), 'mb-4 md:mb-6'),
            ]),

            new BlockType('section-divider', 'Pemisah Seksi', 'between-horizontal-start', 'block', [
                Field::swatches('data.background', 'Warna Latar Seksi', \App\Editor\PaletteOptions::colors('bg_colors'), 'bg-paper', 'bg'),
                // Rilis 59: Otomatis (bawaan) = teks yang terbaca di atas latar yang dipilih, dari palet (text-{slot}-on). Gelap/Terang = penimpaan manual.
                Field::segmented('data.text_color', 'Warna Teks', [
                    self::dot('text-auto', 'Otomatis', 'bg-gradient-to-r from-white to-charcoal', true), // palette-audit: abaikan (penimpaan manual yang disengaja)
                    self::dot('text-charcoal', 'Gelap', 'bg-charcoal'), // palette-audit: abaikan (penimpaan manual yang disengaja)
                    self::dot('text-white', 'Terang', 'bg-white', true), // palette-audit: abaikan (penimpaan manual yang disengaja)
                ], 'text-auto'),
                Field::segmented('data.padding', 'Padding Atas & Bawah', [
                    ['value' => 'py-8 sm:py-12', 'label' => 'Rapat'],
                    ['value' => 'py-16 sm:py-24', 'label' => 'Normal'],
                    ['value' => 'py-24 sm:py-[96px]', 'label' => 'Lebar'],
                ], 'py-16 sm:py-24'),
                // Rilis 122: Hiasan latar = DAFTAR LAPIS saja (tanpa sakelar). Tidak ada lapis = tidak ada hiasan. Nomor 1 paling belakang, nomor terakhir
                // paling depan; tombol naik/turun mengubah urutan tumpukan. Data lama (sakelar + lapis dasar) otomatis menjadi lapis nomor 1.
                Field::repeater('data.orn_more', 'Hiasan latar (SVG), per lapis', self::ornamentLayerFields(), self::ornamentLayerDefaults(), SectionOrnament::MORE_MAX, 'lapis', null, [
                    'front' => 'Paling depan', 'back' => 'Paling belakang',
                    'hint' => 'Lapis nomor 1 paling belakang, nomor terakhir paling depan. Tombol ↑ memindah lapis ke arah belakang, ↓ ke arah depan. Untuk lanskap selebar layar: Ukuran "Selebar seksi", Vertikal Bawah, "Utuh di dalam", dan pengaturan yang sama di semua lapis.',
                ]),
            ]),

            // Kolom. Tinggi baris grid = kolom TERTINGGI; kolom lain diregangkan sebesar itu, lalu isinya disejajarkan pada sumbu Y
            // (Atas / Tengah / Bawah / Bagi rata). Nilai bawaan ada di sini (rilis 35): blok baru langsung punya enam zona kosong,
            // sehingga kanvas bisa menggambar kolom kosongnya (sebelumnya memakai bawaan trait lama yang memberi gap-2).
            new BlockType('multi-columns', 'Kolom', 'columns-4', 'block', [
                // live=true: jumlah kolom mengubah zona di outline, yang dirender server — harus langsung dikirim
                Field::segmented('data.col_count', 'Jumlah Kolom', [
                    ['value' => 2, 'label' => '2'], ['value' => 3, 'label' => '3'], ['value' => 4, 'label' => '4'],
                    ['value' => 5, 'label' => '5'], ['value' => 6, 'label' => '6'],
                ], 2, null, ['live' => true]),
                // Rilis 100: lebar kolom. Pola siap pakai per jumlah kolom (batang mini; persen di tooltip), "Kustom" membuka angka per kolom.
                Field::segmented('data.col_ratio', 'Lebar Kolom', LayoutStyle::ratioOptions(2), LayoutStyle::RATIO_EQUAL, ['data.col_count', 2]),
                Field::segmented('data.col_ratio', 'Lebar Kolom', LayoutStyle::ratioOptions(3), LayoutStyle::RATIO_EQUAL, ['data.col_count', 3]),
                Field::segmented('data.col_ratio', 'Lebar Kolom', LayoutStyle::ratioOptions(4), LayoutStyle::RATIO_EQUAL, ['data.col_count', [4, 5, 6]]),
                Field::segmented('data.col_1_zone_width', 'Lebar Kolom 1 (bagian)', LayoutStyle::partOptions(), 1, ['data.col_ratio', LayoutStyle::RATIO_CUSTOM]),
                Field::segmented('data.col_2_zone_width', 'Lebar Kolom 2 (bagian)', LayoutStyle::partOptions(), 1, ['data.col_ratio', LayoutStyle::RATIO_CUSTOM]),
                Field::segmented('data.col_3_zone_width', 'Lebar Kolom 3 (bagian)', LayoutStyle::partOptions(), 1, ['data.col_ratio', LayoutStyle::RATIO_CUSTOM])->withAnd(['data.col_count', [3, 4, 5, 6]]),
                Field::segmented('data.col_4_zone_width', 'Lebar Kolom 4 (bagian)', LayoutStyle::partOptions(), 1, ['data.col_ratio', LayoutStyle::RATIO_CUSTOM])->withAnd(['data.col_count', [4, 5, 6]]),
                Field::segmented('data.col_5_zone_width', 'Lebar Kolom 5 (bagian)', LayoutStyle::partOptions(), 1, ['data.col_ratio', LayoutStyle::RATIO_CUSTOM])->withAnd(['data.col_count', [5, 6]]),
                Field::segmented('data.col_6_zone_width', 'Lebar Kolom 6 (bagian)', LayoutStyle::partOptions(), 1, ['data.col_ratio', LayoutStyle::RATIO_CUSTOM])->withAnd(['data.col_count', 6]),
                Field::columnShares(),
                Field::toggle('data.mobile_reverse', 'Kolom kanan di atas (urutan HP)', ['data.col_count', 2]),
                Field::segmented('data.align_y', 'Rata Vertikal (terhadap kolom tertinggi)', LayoutStyle::ALIGN_Y, LayoutStyle::ALIGN_Y_DEFAULT),
                Field::segmented('data.align_x', 'Rata Horizontal', ['items-start' => 'Kiri', 'items-center' => 'Tengah', 'items-end' => 'Kanan'], 'items-start'),
                // Kelas gap dipasang renderer pada tiap kolom: ini jarak antar BLOK di dalam satu kolom (jarak antar kolom tetap)
                Field::segmented('data.gap', 'Jarak Antar Blok di Kolom', ['gap-0' => '0px', 'gap-4' => '16px', 'gap-8' => '32px'], 'gap-4'),
                // Rilis 142: menghapus SELURUH jarak bawah Kolom (jarak bawaan renderer 32px + Jarak Bawah dari pembungkus), mis. baris Kolom yang dirapatkan seperti tabel
                Field::toggle('data.no_bottom', 'Tanpa jarak bawah'),
            ], defaults: [
                'col_count' => 2,
                'no_bottom' => false,
                'col_ratio' => LayoutStyle::RATIO_EQUAL,
                'mobile_reverse' => false,
                'align_x' => 'items-start',
                'align_y' => LayoutStyle::ALIGN_Y_DEFAULT,
                'gap' => 'gap-4',
                'col_1_zone' => [], 'col_2_zone' => [], 'col_3_zone' => [], 'col_4_zone' => [], 'col_5_zone' => [], 'col_6_zone' => [],
            ], component: 'editor.container-kids', componentFirst: true), // rilis 65: daftar isi per kolom di atas kontrol

            new BlockType('step-group', 'Grup Langkah (Timeline)', 'list-ordered', 'block', [
                // Rilis 77: Orientasi hanya Vertikal / Horizontal; Poros mengikuti orientasi (vertikal: Kiri, Tengah; horizontal: Atas, Bawah, Tengah).
                // Data lama (horizontal-top / horizontal-bottom, axis = side) dibaca StepStyle::resolve sama seperti sebelumnya dan dirapikan saat panel dibuka.
                Field::segmented('data.orientation', 'Orientasi', StepStyle::ORIENTATIONS, StepStyle::ORIENTATION_DEFAULT),
                Field::segmented('data.axis', 'Poros', StepStyle::AXES, StepStyle::AXIS_DEFAULT, ['data.orientation', ['', 'vertical']]),
                Field::segmented('data.axis_h', 'Poros', StepStyle::AXES_H, StepStyle::AXIS_H_DEFAULT, ['data.orientation', self::STEP_HORIZONTAL]),
                Field::toggle('data.reverse', 'Balik urutan: bawah ke atas', ['data.orientation', ['', 'vertical']]),
                Field::toggle('data.reverse', 'Balik urutan: kanan ke kiri', ['data.orientation', self::STEP_HORIZONTAL]),
                // Rilis 74-75: penanda (angka / titik + label). Label tiap langkah diisi di daftar "Isi langkah" di atas panel ini.
                Field::segmented('data.marker', 'Penanda', StepStyle::MARKERS, StepStyle::MARKER_DEFAULT),
                Field::segmented('data.start_side', 'Kartu Pertama di', StepStyle::STARTS, StepStyle::START_DEFAULT, ['data.axis', 'center'])->withAnd(['data.orientation', ['', 'vertical']]),
                // Rilis 75: horizontal. Poros tengah horizontal: kartu selang-seling atas/bawah. Lebar poros: Tetap (memenuhi kontainer, ada sebaran) atau Geser (selebar isi).
                Field::segmented('data.start_edge', 'Kartu Pertama di', StepStyle::EDGES, StepStyle::EDGE_DEFAULT, ['data.axis_h', 'center'])->withAnd(['data.orientation', self::STEP_HORIZONTAL]),
                Field::segmented('data.fit', 'Lebar Poros', StepStyle::FITS, StepStyle::FIT_DEFAULT, ['data.orientation', self::STEP_HORIZONTAL]),
                Field::segmented('data.justify', 'Sebaran Langkah', StepStyle::JUSTIFIES, StepStyle::JUSTIFY_DEFAULT, ['data.fit', ['', 'fixed']])->withAnd(['data.orientation', self::STEP_HORIZONTAL]),
                Field::segmented('data.step_width', 'Lebar Langkah', StepStyle::WIDTHS, StepStyle::WIDTH_DEFAULT, ['data.orientation', self::STEP_HORIZONTAL]),
                Field::segmented('data.gap', 'Jarak', ['gap-4' => 'Rapat', 'gap-8' => 'Sedang', 'gap-12' => 'Renggang', 'gap-16' => 'Jauh'], 'gap-8'),
                // Rilis 66: bentuk dan warna penanda dari palet (sebelumnya dua isian kelas Tailwind). StepStyle menerjemahkannya ke kelas.
                // Rilis 74: bentuk dan warna latar berlaku juga untuk titik ("Kosong" = tanpa titik, label saja).
                Field::segmented('data.node_shape', 'Bentuk Penanda', StepStyle::SHAPES, StepStyle::SHAPE_DEFAULT),
                // Kondisi memuat '' agar data lama (kunci belum ada = lingkaran) tetap menampilkan pemilih latar
                Field::swatches('data.node_bg', 'Warna Penanda', \App\Editor\PaletteOptions::colors('mini_bg_colors'), 'bg-forest', 'bg', ['data.node_shape', ['', 'square', 'circle', 'rounded']]),
                Field::swatches('data.node_text', 'Warna Angka', \App\Editor\PaletteOptions::colors('text_colors'), 'text-white', 'text', ['data.node_shape', ['', 'square', 'circle', 'rounded']])->withAnd(['data.marker', ['', 'number']]),
                Field::swatches('data.node_ink', 'Warna Angka (tanpa latar)', \App\Editor\PaletteOptions::colors('text_colors'), 'text-forest', 'text', ['data.node_shape', 'none'])->withAnd(['data.marker', ['', 'number']]),
                // Rilis 141: font dan ukuran ANGKA (mode Angka) dan LABEL (mode Titik + label) diatur terpisah. Bawaan = tanpa kelas tambahan.
                Field::select('data.num_font', 'Font Angka', ['' => 'Bawaan (font situs)'] + config('cms.fonts', []), '', ['data.marker', ['', 'number']], ['font' => true]),
                Field::segmented('data.num_size', 'Ukuran Angka', StepStyle::TEXT_SIZES, StepStyle::TEXT_SIZE_DEFAULT, ['data.marker', ['', 'number']]),
                Field::segmented('data.dot_size', 'Ukuran Titik', StepStyle::DOT_SIZES, StepStyle::DOT_DEFAULT, ['data.marker', 'dot']),
                Field::swatches('data.label_color', 'Warna Label', \App\Editor\PaletteOptions::colors('text_colors'), 'text-forest', 'text', ['data.marker', 'dot']),
                Field::select('data.label_font', 'Font Label', ['' => 'Bawaan (font situs)'] + config('cms.fonts', []), '', ['data.marker', 'dot'], ['font' => true]),
                Field::segmented('data.label_size', 'Ukuran Label', StepStyle::TEXT_SIZES, StepStyle::TEXT_SIZE_DEFAULT, ['data.marker', 'dot']),
                Field::swatches('data.line_color', 'Warna Garis', \App\Editor\PaletteOptions::colors('mini_bg_colors'), 'bg-forest', 'bg'),
                Field::segmented('data.line_opacity', 'Kekuatan Garis', StepStyle::OPACITY, StepStyle::OPACITY_DEFAULT),
            ], defaults: [
                'orientation' => StepStyle::ORIENTATION_DEFAULT,
                'marker' => StepStyle::MARKER_DEFAULT,
                'axis' => StepStyle::AXIS_DEFAULT,
                'axis_h' => StepStyle::AXIS_H_DEFAULT,
                'reverse' => false,
                'start_side' => StepStyle::START_DEFAULT,
                'start_edge' => StepStyle::EDGE_DEFAULT,
                'fit' => StepStyle::FIT_DEFAULT,
                'justify' => StepStyle::JUSTIFY_DEFAULT,
                'step_width' => StepStyle::WIDTH_DEFAULT,
                'dot_size' => StepStyle::DOT_DEFAULT,
                'label_color' => 'text-forest',
                'num_font' => '', 'num_size' => StepStyle::TEXT_SIZE_DEFAULT,
                'label_font' => '', 'label_size' => StepStyle::TEXT_SIZE_DEFAULT,
                'gap' => 'gap-8',
                'node_shape' => StepStyle::SHAPE_DEFAULT,
                'node_bg' => 'bg-forest',
                'node_text' => 'text-white',
                'node_ink' => 'text-forest',
                'line_color' => 'bg-forest',
                'line_opacity' => StepStyle::OPACITY_DEFAULT,
                'children' => [],
            ], component: 'editor.container-kids', componentFirst: true), // rilis 65: "Isi langkah" di atas kontrol

            // Eyebrow: label kecil berikon di atas judul. Data: text{id,en}, icon, color (hex), margin_bottom. Renderer: bawaan editor lama.
            new BlockType('eyebrow', 'Eyebrow', 'crosshair', 'block', [
                Field::i18n('data.text', 'Teks Eyebrow'),
                Field::icon('data.icon', 'Ikon', 'newspaper'),
                Field::swatches('data.color', 'Warna', \App\Editor\PaletteOptions::colors('eyebrow_colors'), 'var(--color-coral)', 'hex'),
                Field::segmented('data.margin_bottom', 'Jarak Bawah', self::marginBottom(), Spacing::DEFAULT),
            ]),

            // Gambar. Berkas dipilih lewat File Manager (menulis data.url, data.media_id, data.alt_text). Pilihan tata letak adalah kelas Tailwind
            // yang dicetak renderer gambar; "w-screen" = banner layar penuh (dikenali daftar isi di sections.blade.php).
            new BlockType('image', 'Gambar', 'image-plus', 'block', [
                Field::media('data', 'Pilih gambar dari File Manager'),
                Field::text('data.alt_text', 'Teks Alternatif (SEO dan pembaca layar)', ['placeholder' => 'Jelaskan isi gambar']),
                Field::i18n('data.caption', 'Keterangan Gambar (opsional)'),
                Field::segmented('data.width', 'Lebar', [
                    'w-full' => 'Penuh', 'w-screen' => 'Layar penuh (banner)', 'w-3/4' => '3/4', 'w-1/2' => '1/2', 'w-1/3' => '1/3',
                ], 'w-full'),
                Field::segmented('data.align', 'Posisi', ['mr-auto' => 'Kiri', 'mx-auto' => 'Tengah', 'ml-auto' => 'Kanan'], 'mx-auto'),
                Field::segmented('data.radius', 'Sudut', [
                    'rounded-none' => 'Siku', 'rounded-lg' => 'Halus', 'rounded-2xl' => 'Bulat', 'rounded-3xl' => 'Sangat bulat',
                ], 'rounded-none'),
                // Rilis 100: nyala bila belum dipilih (dulu semua gambar berbayangan; data lama tidak berubah)
                Field::toggle('data.shadow', 'Bayangan', null, true),
                // Tinggi (rilis 35): Otomatis = mengikuti rasio gambar; Penuh = mengisi tinggi kolom (di dalam Kolom yang diregangkan ke
                // kolom tertinggi); angka = tinggi tetap, gambar dipotong/diletakkan sesuai "Pemotongan".
                Field::segmented('data.height', 'Tinggi (angka = rem)', LayoutStyle::IMAGE_HEIGHT, LayoutStyle::IMAGE_HEIGHT_DEFAULT),
                Field::segmented('data.max_height', 'Tinggi Maksimum (bila Tinggi = Auto)', [
                    'max-h-none' => 'Bebas', 'max-h-64' => '16rem', 'max-h-96' => '24rem', 'max-h-[32rem]' => '32rem', 'max-h-[40rem]' => '40rem',
                ], 'max-h-none'),
                Field::segmented('data.object_fit', 'Pemotongan', ['object-cover' => 'Penuhi (potong)', 'object-contain' => 'Utuh'], 'object-cover'),
                Field::segmented('data.margin_bottom', 'Jarak Bawah', self::marginBottom(), Spacing::DEFAULT),
            ]),

            // Kartu Builder: kartu → kolom → elemen. Kontrol blok di sini; daftar kartu, kolom, dan elemen digambar <x-editor.cards>
            // (komponen tambahan), yang memanggil aksi trait (addCardItem, addColumnToCard, ...) dan membuka panel elemen (element:*) bila diklik.
            new BlockType('card-builder', 'Kartu Builder', 'playing-cards-fan', 'block',
                CardPanel::gridFields(self::marginBottom(), Spacing::DEFAULT),
                defaults: [],
                component: 'editor.cards',
            ),

            // Tombol / ajakan bertindak. Tautan internal memakai ID (bukan slug) supaya mengganti slug tidak mematahkan tombol.
            new BlockType('button-builder', 'Tombol', 'mouse-pointer-click', 'block', [
                self::buttonRepeater(),
                Field::segmented('data.align', 'Perataan', ['left' => 'Kiri', 'center' => 'Tengah', 'right' => 'Kanan'], 'left'),
                Field::toggle('data.stack_mobile', 'Tumpuk ke bawah di layar kecil'),
            ], defaults: [
                'align' => 'left',
                'stack_mobile' => true,
                'buttons' => [self::buttonItem()],
            ]),

            // ========================= ELEMEN KARTU =========================
            new BlockType('text', 'Teks', 'square-dashed-text', 'element', [
                Field::i18n('data.content', 'Teks', multi: true, rows: 2),
                Field::toggle('data.style.is_pill', 'Mode Pill'),
                Field::select('data.style.font', 'Tipe Font', config('cms.fonts', []), 'font-fraunces', $notPill, ['font' => true]),
                // Rilis 129: Warna Teks tepat di samping Tipe Font (panel gaya mengalir ke samping; Tipe Font tersembunyi pada Pill, Warna Teks tetap)
                Field::swatches('data.style.color', 'Warna Teks', \App\Editor\PaletteOptions::colors('text_colors'), 'text-ink-soft', 'text'),
                // Rilis 69: enam ukuran (rilis 135: sepuluh, sampai 6XL); ketebalan = satu pilihan; efek boleh digabung; huruf = tiga tombol "Aa" (klik lagi = normal)
                Field::segmented('data.style.size', 'Ukuran', ElementStyle::SIZES, ElementStyle::SIZE_DEFAULT, $notPill),
                Field::segmented('data.style.weight', 'Ketebalan', ElementStyle::WEIGHTS, ElementStyle::WEIGHT_DEFAULT, $notPill),
                Field::glyphs('data.style.effects', 'Efek', [
                    ['value' => 'italic', 'glyph' => 'I', 'title' => 'Miring', 'class' => 'italic'],
                    ['value' => 'underline', 'glyph' => 'U', 'title' => 'Garis bawah', 'class' => 'underline'],
                    ['value' => 'line-through', 'glyph' => 'S', 'title' => 'Coret', 'class' => 'line-through'],
                ], 'many', [], $notPill),
                Field::glyphs('data.style.text_transform', 'Huruf', [
                    ['value' => 'uppercase', 'glyph' => 'AA', 'title' => 'HURUF BESAR'],
                    ['value' => 'lowercase', 'glyph' => 'aa', 'title' => 'huruf kecil'],
                    ['value' => 'capitalize', 'glyph' => 'Aa', 'title' => 'Awal Kata Besar'],
                ], 'one', ElementStyle::CASE_DEFAULT, $notPill),
                // Rilis 137: jarak huruf (tracking). Tidak berlaku untuk pill.
                Field::segmented('data.style.tracking', 'Jarak Huruf', ElementStyle::TRACKINGS, ElementStyle::TRACKING_DEFAULT, $notPill),
                // Rilis 71: rata teks per elemen (juga untuk pill). Kosong = ikuti kolom; klik tombol yang aktif = kembali ke ikuti kolom.
                Field::glyphs('data.style.align', 'Rata Teks', [
                    ['value' => 'text-left', 'icon' => 'align-left', 'title' => 'Rata kiri'],
                    ['value' => 'text-center', 'icon' => 'align-center', 'title' => 'Rata tengah'],
                    ['value' => 'text-right', 'icon' => 'align-right', 'title' => 'Rata kanan'],
                    ['value' => 'text-justify', 'icon' => 'align-justify', 'title' => 'Rata kiri-kanan'],
                ], 'one', ''),
                // Rilis 127: lebar maksimum teks (satuan ch). Penuh = selebar kolom (tampilan lama). Tidak berlaku untuk pill.
                Field::segmented('data.style.measure', 'Lebar Teks', ElementStyle::MEASURES, ElementStyle::MEASURE_DEFAULT, $notPill),
                // Rilis 137: tautan teks (opsional): seluruh teks elemen menjadi tautan (aturan sama dengan tautan gambar). Nama tujuan di data.link_label.
                Field::urlLink('data.link', 'Tautan teks (opsional)'),
                // Rilis 61: semua warna dari palet (nilai tersimpan bg-{slot}); nama lama (bg-goldy-soft) tetap tampil terpilih pada slotnya.
                Field::swatches('data.style.pill_bg', 'Warna Latar Pill', \App\Editor\PaletteOptions::colors('mini_bg_colors'), 'bg-aurum-soft', 'bg', $isPill),
                Field::segmented('data.style.pill_radius', 'Bentuk Pill', ['rounded-md' => 'Bulat Sedikit', 'rounded-full' => 'Lingkaran'], 'rounded-md', $isPill),
                self::elementMargin(true),
            ], defaults: [
                'content' => '@locales',
                'link' => '', 'link_label' => '', // rilis 137: tautan teks
                'style' => [
                    'is_pill' => false, 'font' => 'font-jakarta', 'weight' => 'font-normal', 'size' => 'text-[15px]', 'text_transform' => 'normal-case', 'effects' => [], 'align' => '', 'measure' => ElementStyle::MEASURE_NEW, 'tracking' => ElementStyle::TRACKING_DEFAULT,
                    'pill_bg' => 'bg-aurum-soft', 'pill_radius' => 'rounded-md', 'color' => 'text-ink-soft', 'margin' => 'mb-2',
                ],
            ]),

            new BlockType('icon', 'Ikon', 'shapes', 'element', [
                Field::icon('data.content.icon', 'Ikon', 'box'),
                Field::swatches('data.style.bg', 'Latar Ikon', array_merge([
                    ['name' => 'Transparan', 'value' => 'bg-transparent', 'is_transparent' => true, 'group' => 'Dasar'],
                ], \App\Editor\PaletteOptions::colors('mini_bg_colors')), 'bg-aurum-soft', 'bg'),
                Field::swatches('data.style.color', 'Warna Ikon', \App\Editor\PaletteOptions::colors('text_colors'), 'text-forest', 'text'),
                Field::segmented('data.style.size', 'Ukuran', self::sizeSquares([
                    'w-10 h-10 md:w-12 md:h-12' => ['Standar', 'h-2.5 w-2.5'],
                    'w-16 h-16 md:w-20 md:h-20' => ['Sedang', 'h-3.5 w-3.5'],
                    'w-24 h-24 md:w-32 md:h-32' => ['Besar', 'h-4 w-4'],
                ]), 'w-10 h-10 md:w-12 md:h-12', null, ['compact' => true]),
                Field::segmented('data.style.radius', 'Sudut Ikon', self::shapes([
                    'rounded-[14px]' => ['Agak Bulat', 'rounded-md'],
                    'rounded-full' => ['Lingkaran', 'rounded-full'],
                ]), 'rounded-[14px]', null, ['compact' => true]),
                self::elementMargin(),
            ], defaults: [
                'content' => ['icon' => 'box'],
                'style' => ['bg' => 'bg-aurum-soft', 'color' => 'text-forest', 'size' => 'w-10 h-10 md:w-12 md:h-12', 'radius' => 'rounded-[14px]', 'margin' => ElementStyle::MARGIN_OTHER],
            ]),

            new BlockType('initials', 'Inisial Nama', 'a-large-small', 'element', [
                Field::text('data.content.text', 'Inisial', ['maxlength' => 3, 'placeholder' => 'Contoh: JD', 'upper' => true]),
                Field::segmented('data.style.size', 'Ukuran', [
                    ['value' => 'w-10 h-10 md:w-12 md:h-12 text-sm md:text-base', 'title' => 'Standar', 'label' => 'A'],
                    ['value' => 'w-16 h-16 md:w-20 md:h-20 text-xl md:text-2xl', 'title' => 'Sedang', 'label' => 'A'],
                    ['value' => 'w-24 h-24 md:w-32 md:h-32 text-3xl md:text-5xl', 'title' => 'Besar', 'label' => 'A'],
                    ['value' => 'w-32 h-32 md:w-48 md:h-48 text-5xl md:text-7xl', 'title' => 'Paling Besar', 'label' => 'A'],
                ], 'w-16 h-16 md:w-20 md:h-20 text-xl md:text-2xl'),
                Field::segmented('data.style.radius', 'Bentuk', self::shapes([
                    'rounded-md' => ['Kotak', 'rounded-sm'],
                    'rounded-[20px]' => ['Agak Bulat', 'rounded-md'],
                    'rounded-full' => ['Lingkaran', 'rounded-full'],
                ]), 'rounded-full', null, ['compact' => true]),
                Field::swatches('data.style.bg_color', 'Warna Latar', \App\Editor\PaletteOptions::colors('mini_bg_colors'), 'bg-forest', 'bg'),
                Field::swatches('data.style.text_color', 'Warna Teks', \App\Editor\PaletteOptions::colors('text_colors'), 'text-white', 'text'),
                Field::segmented('data.style.border', 'Garis Tepi', ['border-0' => '0', 'border' => '1', 'border-2' => '2', 'border-4' => '4'], 'border-0'),
                // Trait menulis 'border-transparent' sebagai nilai bawaan, tetapi opsi itu dikomentari di
                // cms.design.avatar_border_colors — ditambahkan di sini supaya nilai bawaan bisa dipilih.
                Field::swatches('data.style.border_color', 'Warna Tepian', array_merge([
                    ['name' => 'Transparan', 'value' => 'border-transparent', 'preview' => 'bg-transparent', 'is_transparent' => true],
                ], \App\Editor\PaletteOptions::colors('avatar_border_colors')), 'border-transparent', 'preview'),
                self::elementMargin(),
            ], defaults: [
                'content' => ['text' => ''],
                'style' => [
                    'size' => 'w-16 h-16 md:w-20 md:h-20 text-xl md:text-2xl', 'radius' => 'rounded-full', 'bg_color' => 'bg-forest',
                    'text_color' => 'text-white', 'border' => 'border-0', 'border_color' => 'border-transparent', 'margin' => ElementStyle::MARGIN_OTHER,
                ],
            ]),

            new BlockType('profile_photo', 'Foto Profil', 'image', 'element', [
                Field::media('data.content', 'Foto'),
                Field::text('data.content.alt', 'Teks Alternatif', ['placeholder' => 'Teks Alternatif (Untuk SEO & Tunanetra)']),
                // Rilis 130: pilihan terakhir = selebar kolom; pada rasio selain 1:1 hanya LEBAR yang dipakai (tinggi mengikuti rasio)
                Field::segmented('data.style.size', 'Ukuran', self::sizeSquares([
                    'w-10 h-10 md:w-12 md:h-12' => ['Standar', 'h-2.5 w-2.5'],
                    'w-16 h-16 md:w-20 md:h-20' => ['Sedang', 'h-3.5 w-3.5'],
                    'w-24 h-24 md:w-32 md:h-32' => ['Besar', 'h-4 w-4'],
                    'w-32 h-32 md:w-48 md:h-48' => ['Paling Besar', 'h-5 w-5'],
                    'w-full' => ['Selebar Kolom', 'h-3 w-7'],
                ]), 'w-16 h-16 md:w-20 md:h-20', null, ['compact' => true]),
                Field::segmented('data.style.ratio', 'Rasio', ElementStyle::AVATAR_RATIOS, ElementStyle::AVATAR_RATIO_DEFAULT),
                // Lingkaran hanya untuk bingkai persegi. '' = data lama tanpa kunci rasio (dianggap 1:1).
                Field::segmented('data.style.radius', 'Bentuk', self::shapes([
                    'rounded-md' => ['Kotak', 'rounded-md'],
                    'rounded-[20px]' => ['Agak Bulat', 'rounded-[8px]'],
                    'rounded-full' => ['Lingkaran', 'rounded-full'],
                ]), 'rounded-full', ['data.style.ratio', ['1/1', '']], ['compact' => true]),
                Field::segmented('data.style.radius', 'Bentuk', self::shapes([
                    'rounded-md' => ['Kotak', 'rounded-md'],
                    'rounded-[20px]' => ['Agak Bulat', 'rounded-[8px]'],
                ]), 'rounded-[20px]', ['data.style.ratio', ['4/5', '3/4', '2/3', '4/3', '3/2', '16/9']], ['compact' => true]),
                Field::segmented('data.style.fit', 'Isi Bingkai', ElementStyle::FITS, ElementStyle::FIT_DEFAULT),
                // Posisi fokus: bagian foto yang dipertahankan saat dipotong (mis. Atas agar wajah tidak terpotong)
                Field::segmented('data.style.position', 'Posisi Fokus', ElementStyle::AVATAR_POSITIONS, ElementStyle::AVATAR_POSITION_DEFAULT, ['data.style.fit', ['cover', '']]),
                Field::swatches('data.style.frame_bg', 'Warna Latar Bingkai', \App\Editor\PaletteOptions::colors('card_bg_colors'), ElementStyle::AVATAR_BG_DEFAULT, 'bg', ['data.style.fit', 'contain']),
                Field::segmented('data.style.border', 'Garis Tepi', ['border-0' => 'Tanpa Garis', 'border-2' => 'Tipis (2px)', 'border-4' => 'Tebal (4px)'], 'border-0'),
                Field::swatches('data.style.border_color', 'Warna Garis', array_merge(
                    \App\Editor\PaletteOptions::colors('card_border_colors'),
                    [['name' => 'Abu-abu', 'value' => 'border-gray-200', 'preview' => 'bg-gray-200', 'hex' => '#E5E7EB', 'group' => 'Dasar']],
                ), 'border-transparent', 'preview'),
                self::elementMargin(),
            ], defaults: [
                'content' => ['url' => '', 'media_id' => null, 'alt' => ''],
                'style' => [
                    'size' => 'w-16 h-16 md:w-20 md:h-20', 'ratio' => ElementStyle::AVATAR_RATIO_DEFAULT, 'radius' => 'rounded-full',
                    'fit' => ElementStyle::FIT_DEFAULT, 'position' => ElementStyle::AVATAR_POSITION_DEFAULT, 'frame_bg' => ElementStyle::AVATAR_BG_DEFAULT,
                    'border' => 'border-0', 'border_color' => 'border-transparent', 'margin' => ElementStyle::MARGIN_OTHER,
                ],
            ]),

            // Rilis 69: gambar biasa di dalam kartu (mengikuti ruang dalam kartu). Konten {url, media_id, alt, caption{id,en}, link, link_label}.
            new BlockType('image', 'Gambar', 'image-plus', 'element', [
                Field::media('data.content', 'Gambar'),
                Field::text('data.content.alt', 'Teks Alternatif', ['placeholder' => 'Teks Alternatif (Untuk SEO & Tunanetra)']),
                Field::i18n('data.content.caption', 'Keterangan Gambar (opsional)'),
                Field::urlLink('data.content.link', 'Tautan gambar (opsional)'),
                Field::segmented('data.style.ratio', 'Rasio', ElementStyle::RATIOS, ElementStyle::RATIO_DEFAULT),
                Field::segmented('data.style.fit', 'Isi Kotak', ElementStyle::FITS, ElementStyle::FIT_DEFAULT, ['data.style.ratio', ['1/1', '4/3', '3/2', '16/9']]),
                Field::segmented('data.style.radius', 'Sudut', ElementStyle::RADII, ElementStyle::RADIUS_DEFAULT),
                // Rilis 100: mati bila belum dipilih (elemen Gambar di kartu selama ini tanpa bayangan)
                Field::toggle('data.style.shadow', 'Bayangan', null, false),
                self::elementMargin(),
            ], defaults: [
                'content' => ['url' => '', 'media_id' => null, 'alt' => '', 'caption' => '@locales', 'link' => '', 'link_label' => ''],
                'style' => ['ratio' => ElementStyle::RATIO_DEFAULT, 'fit' => ElementStyle::FIT_DEFAULT, 'radius' => ElementStyle::RADIUS_DEFAULT, 'shadow' => false, 'margin' => ElementStyle::MARGIN_OTHER],
            ]),

            // Rilis 102: Tombol di dalam kartu (nama jenis sama dengan blok Tombol; blok dan elemen dipisah oleh `kind`, seperti Gambar).
            // Data elemen berbentuk sama dengan blok (align, stack_mobile, buttons) ditambah style.margin; dirender oleh renderer blok yang sama.
            new BlockType('button-builder', 'Tombol', 'mouse-pointer-click', 'element', [
                self::buttonRepeater(),
                Field::segmented('data.align', 'Perataan', ['left' => 'Kiri', 'center' => 'Tengah', 'right' => 'Kanan'], 'left'),
                Field::toggle('data.stack_mobile', 'Tumpuk ke bawah di layar kecil', null, true),
                self::elementMargin(),
            ], defaults: [
                'align' => 'left',
                'stack_mobile' => true,
                'buttons' => [self::buttonItem()],
                'style' => ['margin' => ElementStyle::MARGIN_OTHER],
            ]),

            // Rilis 124: garis pemisah di antara elemen kartu (teks, ikon, gambar, tombol, ...). Tanpa isi; hanya gaya.
            new BlockType('divider', 'Garis Pemisah', 'separator-horizontal', 'element', [
                Field::swatches('data.style.color', 'Warna Garis', array_merge(
                    \App\Editor\PaletteOptions::colors('card_border_colors'),
                    [['name' => 'Abu-abu', 'value' => 'border-gray-200', 'preview' => 'bg-gray-200', 'hex' => '#E5E7EB', 'group' => 'Dasar']],
                ), ElementStyle::DIVIDER_COLOR_DEFAULT, 'preview'),
                Field::segmented('data.style.opacity', 'Kekuatan', self::opts(ElementStyle::DIVIDER_OPACITY), ElementStyle::DIVIDER_DEFAULTS['opacity']),
                Field::segmented('data.style.thick', 'Tebal', self::opts(ElementStyle::DIVIDER_THICK), ElementStyle::DIVIDER_DEFAULTS['thick']),
                Field::segmented('data.style.line', 'Bentuk', self::opts(ElementStyle::DIVIDER_LINE), ElementStyle::DIVIDER_DEFAULTS['line']),
                Field::segmented('data.style.width', 'Panjang', self::opts(ElementStyle::DIVIDER_WIDTH), ElementStyle::DIVIDER_DEFAULTS['width']),
                Field::segmented('data.style.top', 'Jarak Atas', self::opts(ElementStyle::DIVIDER_TOP), ElementStyle::DIVIDER_DEFAULTS['top']),
                self::elementMargin(),
            ], defaults: [
                'content' => [],
                'style' => ElementStyle::DIVIDER_DEFAULTS,
            ]),

            new BlockType('accordion', 'FAQ / Akordion', 'list-chevrons-up-down', 'element', [
                Field::i18n('data.content.question', 'Pertanyaan'),
                Field::i18n('data.content.answer', 'Jawaban', multi: true, rows: 3),
                Field::segmented('data.style.theme', 'Warna Aksen Teks & Ikon', [
                    self::dot('foresty', 'Foresty', 'bg-foresty'),
                    self::dot('coral', 'Coral', 'bg-coral'),
                    self::dot('dark', 'Gelap', 'bg-gray-800'),
                ], 'foresty'),
                self::elementMargin(),
            ], defaults: [
                'content' => ['question' => '@locales', 'answer' => '@locales'],
                'style' => ['theme' => 'foresty', 'margin' => ElementStyle::MARGIN_OTHER],
            ]),

            // Rilis 129: Lipat / Selengkapnya. Penanda di kolom kartu: elemen di BAWAHNYA (kolom yang sama) terlipat di situs, satu tombol membuka/menutup.
            // Di kanvas semuanya terbuka dan penanda tampil sebagai pita. Lihat CardCollapse.
            new BlockType(\App\Content\Blocks\CardCollapse::TYPE, 'Lipat / Selengkapnya', 'chevrons-down-up', 'element', [
                Field::i18n('data.content.more', 'Teks tombol buka (elemen di BAWAH elemen ini ikut terlipat)'),
                Field::i18n('data.content.less', 'Teks tombol tutup'),
                Field::segmented('data.style.look', 'Gaya Tombol', \App\Content\Blocks\CardCollapse::LOOKS, 'link'),
                Field::segmented('data.style.align', 'Posisi Tombol', \App\Content\Blocks\CardCollapse::ALIGNS, 'start'),
                Field::toggle('data.style.open', 'Terbuka dari awal'),
                self::elementMargin(),
            ], defaults: [
                'content' => ['more' => '@locales', 'less' => '@locales'],
                'style' => ['look' => 'link', 'align' => 'start', 'open' => false, 'margin' => ElementStyle::MARGIN_OTHER],
            ]),
        ];

        $all = [];
        foreach ($defs as $def) {
            $all[$def->panelKey()] = $def;
        }

        // Blok modul (app/Editor/Blocks/*Block.php): ditambahkan otomatis; tidak boleh menimpa tipe bawaan.
        foreach (class_exists(Modules::class) ? Modules::all() : [] as $module) {
            $def = $module::definition();
            $all[$def->panelKey()] ??= $def;
        }

        // Jarak bawah untuk SEMUA blok tingkat atas (rilis 32). Blok yang sudah punya kontrolnya sendiri (judul, paragraf, eyebrow, gambar:
        // data.margin_bottom; kartu: data.grid.margin_bottom) dibiarkan. Pemisah seksi tidak punya margin (ia mengatur padding seksi).
        foreach ($all as $key => $def) {
            if ($def->kind === 'block' && $def->type !== 'section-divider' && ! $def->hasField('data.margin_bottom', 'data.grid.margin_bottom')) {
                $all[$key] = $def->withFields([Field::segmented('data.margin_bottom', 'Jarak Bawah', self::marginBottom(), Spacing::DEFAULT)]);
            }
        }

        // Rilis 70: padding samping dan atas-bawah untuk SEMUA blok tingkat atas, dicetak pembungkus di sections.blade.php.
        // Dikecualikan: pemisah seksi (mengatur padding seksi sendiri) dan kartu (punya padding per kartu di panel kartu).
        foreach ($all as $key => $def) {
            if ($def->kind === 'block' && ! in_array($def->type, ['section-divider', 'card-builder'], true) && ! $def->hasField('data.pad_x', 'data.pad_y')) {
                $all[$key] = $def->withFields([
                    Field::segmented('data.pad_x', 'Ruang Samping', BoxPadding::options('Tanpa', false), ''),
                    Field::segmented('data.pad_y', 'Ruang Atas-Bawah', BoxPadding::options('Tanpa', false), ''),
                ]);
            }
        }

        return $all;
    }
}
