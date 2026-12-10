<?php

namespace App\Content\Blocks;

/**
 * Hiasan latar Pemisah Seksi (rilis 107). Satu gambar SVG dari File Manager diletakkan di belakang isi seksi.
 *
 * Data (kunci datar pada blok Pemisah Seksi):
 *   orn_on      bool      menyala? (bawaan MATI: seksi lama tidak berubah)
 *   orn_svg     {url, media_id}  berkas dari File Manager; hanya media_id yang dipakai (alamat dibentuk ulang dari Media)
 *   orn_x       kiri | tengah | kanan        orn_y   atas | tengah | bawah
 *   orn_edge    tepi (menempel & terpotong di tepi) | dalam (utuh di dalam seksi)
 *   orn_anchor  layar (patokan = tepi layar/seksi, bawaan) | isi (patokan = batas isi max-w-7xl, sejajar dengan teks dan kartu; rilis 109)
 *   orn_size    kecil | sedang | besar       orn_motion   putar-pelan | putar | melayang | diam
 *   orn_color   asli | satu | dua            orn_c1 / orn_c2   var(--color-slot) dari palet
 *   orn_opacity 10 | 20 | 40 | 70 | 100
 *   orn_more    (rilis 121; sejak RILIS 122 satu-satunya bentuk data) DAFTAR LAPIS, maksimal 6. Urutan daftar = urutan tumpukan: nomor 1 PALING BELAKANG,
 *               nomor terakhir PALING DEPAN. Tidak ada sakelar "menyala": hiasan ada bila daftar punya lapis. Isi tiap lapis: svg, x, y, edge, anchor,
 *               size, motion, color, c1, c2, opacity (nama kunci yang sama TANPA awalan orn_).
 *   orn_on, orn_svg, orn_x ... orn_opacity   BENTUK LAMA (rilis 107-121: sakelar + satu lapis dasar). Tidak lagi ada di panel. migrate() mengubahnya
 *               menjadi lapis nomor 1 dari orn_more (sakelar mati = tidak ada lapis, persis seperti dulu) di tiga tempat: saat render
 *               (layersFromData), saat simpan (keep) dan saat editor memuat halaman (migrateBlocks). Data lama di basis data tidak perlu diubah.
 *
 * Ukuran TIDAK tetap dan TIDAK ikut membengkak: tinggi = min(% tinggi seksi, % tinggi layar, batas px). Hiasan diposisikan mutlak di dalam
 * pembungkus yang memotong (overflow hidden) seukuran seksi, jadi ia tidak pernah menambah tinggi seksi dan tidak menimbulkan gulir mendatar.
 * Animasi berhenti pada prefers-reduced-motion. Murni kecuali load() (membaca berkas lewat model Media); semua nilai yang dicetak berasal
 * dari daftar putih di bawah, SVG-nya lewat SvgSanitizer.
 */
final class SectionOrnament
{
    public const X = ['kiri' => 'Kiri', 'tengah' => 'Tengah', 'kanan' => 'Kanan'];
    public const Y = ['atas' => 'Atas', 'tengah' => 'Tengah', 'bawah' => 'Bawah'];
    public const EDGE = ['tepi' => 'Terpotong di tepi', 'dalam' => 'Utuh di dalam'];
    public const ANCHOR = ['layar' => 'Tepi layar', 'isi' => 'Batas isi'];
    public const SIZE = ['kecil' => 'Kecil', 'sedang' => 'Sedang', 'besar' => 'Besar', 'penuh' => 'Selebar seksi'];
    /** Rilis 123: titik putar rotasi. "tengah" = pusat gambar; "kustom" = px, py (% lebar / tinggi GAMBAR, 0 sampai 100, satu desimal). */
    public const PIVOT = ['tengah' => 'Tengah gambar', 'kustom' => 'Atur sendiri'];
    public const MOTION = ['putar-pelan' => 'Putar pelan', 'putar' => 'Putar', 'melayang' => 'Melayang', 'diam' => 'Diam'];
    public const COLOR = ['asli' => 'Warna asli', 'satu' => 'Satu warna', 'dua' => 'Dua warna'];
    public const OPACITY = [10, 20, 40, 70, 100];
    /** Jumlah maksimal lapis per seksi (rilis 121: 5 tambahan + 1 dasar; rilis 122: satu daftar berisi 6). */
    public const MORE_MAX = 6;
    /** Kunci satu lapis (tanpa awalan orn_). */
    /** Kunci BENTUK LAMA (sakelar + lapis dasar) yang di rilis 122 dilebur ke daftar orn_more oleh migrate(). */
    public const LEGACY_KEYS = ['orn_on', 'orn_svg', 'orn_x', 'orn_y', 'orn_edge', 'orn_anchor', 'orn_size', 'orn_motion', 'orn_color', 'orn_c1', 'orn_c2', 'orn_opacity'];
    /** Nama lapis (rilis 127): teks bebas opsional untuk judul baris daftar di panel; tidak ikut render dan bukan kunci bentuk lama (tak ada orn_name). */
    public const NAME_MAX = 60;
    public const LAYER_KEYS = ['svg', 'x', 'y', 'edge', 'anchor', 'size', 'motion', 'color', 'c1', 'c2', 'opacity', 'pivot', 'px', 'py'];

    /** Bawaan LAPIS BARU. Rilis 123: edge = "Utuh di dalam" (dulu "Terpotong di tepi"); kunci pivot/px/py baru. */
    public const DEFAULTS = [
        'x' => 'kanan', 'y' => 'tengah', 'edge' => 'dalam', 'anchor' => 'layar', 'size' => 'sedang', 'motion' => 'putar-pelan', 'color' => 'asli',
        'c1' => 'var(--color-aurum)', 'c2' => 'var(--color-paper)', 'opacity' => 40, 'pivot' => 'tengah', 'px' => 50.0, 'py' => 50.0,
    ];

    /** Bawaan bentuk LAMA (rilis 107-122), dipakai migrate()/fromData() untuk kunci orn_* yang tidak pernah disimpan, supaya seksi lama tampil sama persis. */
    public const LEGACY_DEFAULTS = ['x' => 'kanan', 'y' => 'tengah', 'edge' => 'tepi', 'anchor' => 'layar', 'size' => 'sedang', 'motion' => 'putar-pelan', 'color' => 'asli'];

    /** "Terpotong di tepi": hiasan bergeser sebesar ini (% ukurannya) ke luar seksi. 30% = pusatnya masih 20% ukuran di dalam tepi, jadi garis yang melewati pusat tidak jatuh persis di tepi. */
    private const EDGE_SHIFT = 30;
    /** "Selebar seksi": tinggi minimum = min(px, % tinggi patokan). */
    private const FULL_MIN_PX = 180;
    private const FULL_MIN_PCT = 45;

    /** ukuran: [% tinggi seksi, % tinggi layar (vh), batas px] -> tinggi = min(...) */
    private const SIZES = ['kecil' => [35, 30, 200], 'sedang' => [60, 50, 380], 'besar' => [90, 75, 640]];   // 'penuh' tidak ada di sini (selebar patokan)
    private const MOTION_CLASS = ['putar-pelan' => 'ysbh-orn-spin-slow', 'putar' => 'ysbh-orn-spin', 'melayang' => 'ysbh-orn-float', 'diam' => ''];

    /** Hanya untuk pengujian: pengganti load() (callable int -> ?string). */
    public static $loaderOverride = null;

    /** @var array<int,?string> */
    private static array $raw = [];

    private static function pick(mixed $v, array $allowed, string $default): string
    {
        return is_string($v) && isset($allowed[$v]) ? $v : $default;
    }

    private static function on(mixed $v): bool
    {
        return $v === true || $v === 1 || $v === '1' || $v === 'true' || $v === 'on';
    }

    private static function mediaId(mixed $svg): int
    {
        if (!is_array($svg)) {
            return 0;
        }
        $id = $svg['media_id'] ?? null;

        return (is_int($id) || (is_string($id) && ctype_digit($id))) && (int) $id > 0 ? (int) $id : 0;
    }

    private static function colorVar(mixed $v, string $default): string
    {
        if (class_exists(\App\Content\Palette::class)) {
            return \App\Content\Palette::colorVar($v) ?? $default;
        }

        return is_string($v) && preg_match('/^var\(--color-[a-z0-9-]{1,20}\)$/D', $v) === 1 ? $v : $default;
    }

    private static function num(float $v): string
    {
        return rtrim(rtrim(number_format($v, 1, '.', ''), '0'), '.');
    }

    /** Titik putar: angka 0 sampai 100 (satu desimal); selain itu bawaan (50). */
    private static function pct(mixed $v, float $default): float
    {
        return is_numeric($v) && is_finite((float) $v) ? round(max(0.0, min(100.0, (float) $v)), 1) : $default;
    }

    /** Satu lapis (kunci TANPA awalan orn_) -> pengaturan sah, atau null bila belum ada SVG (media_id). Nilai tak sah diganti bawaan. */
    private static function layer(array $src): ?array
    {
        $id = self::mediaId($src['svg'] ?? null);
        if ($id === 0) {
            return null;
        }
        $d = self::DEFAULTS;
        $opacity = $src['opacity'] ?? $d['opacity'];

        return [
            'media_id' => $id,
            'x' => self::pick($src['x'] ?? null, self::X, $d['x']),
            'y' => self::pick($src['y'] ?? null, self::Y, $d['y']),
            'edge' => self::pick($src['edge'] ?? null, self::EDGE, $d['edge']),
            'anchor' => self::pick($src['anchor'] ?? null, self::ANCHOR, $d['anchor']),
            'size' => self::pick($src['size'] ?? null, self::SIZE, $d['size']),
            'motion' => self::pick($src['motion'] ?? null, self::MOTION, $d['motion']),
            'color' => self::pick($src['color'] ?? null, self::COLOR, $d['color']),
            'c1' => self::colorVar($src['c1'] ?? null, $d['c1']),
            'c2' => self::colorVar($src['c2'] ?? null, $d['c2']),
            'opacity' => in_array($opacity, self::OPACITY, true) ? (int) $opacity : (is_string($opacity) && in_array((int) $opacity, self::OPACITY, true) ? (int) $opacity : $d['opacity']),
            'pivot' => self::pick($src['pivot'] ?? null, self::PIVOT, $d['pivot']),
            'px' => self::pct($src['px'] ?? null, $d['px']),
            'py' => self::pct($src['py'] ?? null, $d['py']),
        ];
    }

    /** Kunci datar orn_* pada blok -> sumber satu lapis (lapis dasar). */
    private static function baseSource(array $data): array
    {
        $src = [];
        foreach (self::LAYER_KEYS as $k) {
            // kunci lama yang tak pernah disimpan memakai bawaan LAMA (rilis 123 mengubah bawaan lapis baru; seksi lama tidak boleh ikut berubah)
            $src[$k] = $data['orn_' . $k] ?? (self::LEGACY_DEFAULTS[$k] ?? null);
        }

        return $src;
    }

    /**
     * BENTUK LAMA (rilis 107-121): data Pemisah Seksi -> pengaturan lapis dasar yang sah, atau null bila sakelar mati / belum ada SVG.
     * Sejak rilis 122 tidak dipakai render lagi (lihat layersFromData); dipertahankan sebagai pembaca bentuk lama dan untuk tes.
     *
     * @return array{media_id:int,x:string,y:string,edge:string,anchor:string,size:string,motion:string,color:string,c1:string,c2:string,opacity:int}|null
     */
    public static function fromData(array $data): ?array
    {
        return self::on($data['orn_on'] ?? false) ? self::layer(self::baseSource($data)) : null;
    }

    /**
     * Lapis yang sah dari orn_more, urutan daftar = urutan tumpukan (yang terakhir paling depan). Lapis tanpa SVG dilewati; lebih dari MORE_MAX
     * item diabaikan. Tidak memigrasi bentuk lama (lihat layersFromData).
     *
     * @return list<array>
     */
    public static function moreFromData(array $data): array
    {
        $more = $data['orn_more'] ?? null;
        if (!is_array($more)) {
            return [];
        }
        $out = [];
        foreach (array_slice(array_values($more), 0, self::MORE_MAX) as $item) {
            if (is_array($item) && ($l = self::layer($item)) !== null) {
                $out[] = $l;
            }
        }

        return $out;
    }

    /**
     * Rilis 122: bentuk lama (sakelar orn_on + lapis dasar orn_*) -> satu daftar orn_more. Data tanpa kunci lama dikembalikan APA ADANYA.
     * - sakelar mati / tidak ada (bentuk lama): dulu tidak ada hiasan yang tampil, jadi daftar menjadi KOSONG (lapis tambahan yang tersisa
     *   pun tidak tampil dulu, dan tidak dimunculkan sekarang);
     * - sakelar menyala: lapis dasar yang punya SVG menjadi lapis NOMOR 1 (paling belakang), diikuti lapis tambahan lama sesuai urutannya;
     * - semua kunci lama dibuang. Idempoten: memigrasi hasil migrasi tidak mengubah apa pun.
     */
    public static function migrate(array $data): array
    {
        $has = false;
        foreach (self::LEGACY_KEYS as $k) {
            if (array_key_exists($k, $data)) {
                $has = true;
                break;
            }
        }
        if (!$has) {
            return $data;
        }
        $list = [];
        if (self::on($data['orn_on'] ?? false)) {
            $src = self::baseSource($data);
            if (self::mediaId($src['svg']) !== 0) {
                $list[] = $src;
            }
            if (is_array($data['orn_more'] ?? null)) {
                foreach (array_values($data['orn_more']) as $item) {
                    if (is_array($item)) {
                        $list[] = $item;
                    }
                }
            }
        }
        foreach (self::LEGACY_KEYS as $k) {
            unset($data[$k]);
        }
        $data['orn_more'] = array_slice($list, 0, self::MORE_MAX);

        return $data;
    }

    /**
     * Rilis 122: migrate() untuk semua blok Pemisah Seksi di sebuah daftar blok (dipakai saat editor memuat halaman, supaya data lama tampil
     * di panel sebagai lapis nomor 1). Blok lain tidak disentuh.
     *
     * @param array<string,array> $blocks
     * @return array<string,array>
     */
    public static function migrateBlocks(array $blocks): array
    {
        foreach ($blocks as $id => $block) {
            if (is_array($block) && in_array(strtolower(str_replace('_', '-', (string) ($block['type'] ?? ''))), ['section-divider'], true) && is_array($block['data'] ?? null)) {
                $blocks[$id]['data'] = self::migrate($block['data']);
            }
        }

        return $blocks;
    }

    /**
     * SEMUA lapis hiasan sebuah seksi, dari paling belakang ke paling depan (urutan daftar). Data bentuk lama dimigrasikan dulu (migrate).
     * Lapis tanpa SVG / berkas hilang dilewati; lapis lain tetap tampil.
     *
     * @return list<array>
     */
    public static function layersFromData(array $data): array
    {
        return self::moreFromData(self::migrate($data));
    }

    /**
     * Pembersih saat SIMPAN (BlockSanitizer): bentuk lama dimigrasikan dulu (migrate), lalu hanya orn_more yang disentuh; nilai tak sah diganti
     * bawaan. Lapis yang BARU ditambahkan dan belum diberi berkas tetap disimpan (svg kosong) supaya tidak hilang di tengah penyuntingan.
     * Non-destruktif untuk kunci lain; data tanpa kunci hiasan sama sekali tidak berubah.
     */
    public static function keep(array $data): array
    {
        $data = self::migrate($data);
        if (array_key_exists('orn_more', $data)) {
            $list = [];
            if (is_array($data['orn_more'])) {
                foreach (array_slice(array_values($data['orn_more']), 0, self::MORE_MAX) as $item) {
                    if (is_array($item)) {
                        $list[] = self::keepLayer($item);
                    }
                }
            }
            $data['orn_more'] = $list;
        }

        return $data;
    }

    /** Satu lapis saat SIMPAN: nilai tak sah -> bawaan; svg dipangkas ke {url, media_id} (tanpa berkas: bentuk kosong); kunci asing dibuang. */
    private static function keepLayer(array $item): array
    {
        $d = self::DEFAULTS;
        $id = self::mediaId($item['svg'] ?? null);
        $url = is_array($item['svg'] ?? null) && is_string($item['svg']['url'] ?? null) && strlen($item['svg']['url']) <= 2000 ? $item['svg']['url'] : '';
        $out = ['svg' => $id === 0 ? ['media_id' => null, 'url' => ''] : ['url' => $url, 'media_id' => $id]];
        foreach (['x' => self::X, 'y' => self::Y, 'edge' => self::EDGE, 'anchor' => self::ANCHOR, 'size' => self::SIZE, 'motion' => self::MOTION, 'color' => self::COLOR] as $k => $allowed) {
            $out[$k] = self::pick($item[$k] ?? null, $allowed, $d[$k]);
        }
        $out['c1'] = self::colorVar($item['c1'] ?? null, $d['c1']);
        $out['c2'] = self::colorVar($item['c2'] ?? null, $d['c2']);
        $o = $item['opacity'] ?? null;
        $out['opacity'] = is_numeric($o) && in_array((int) $o, self::OPACITY, true) ? (int) $o : $d['opacity'];
        $out['pivot'] = self::pick($item['pivot'] ?? null, self::PIVOT, $d['pivot']);
        $out['px'] = self::pct($item['px'] ?? null, $d['px']);
        $out['py'] = self::pct($item['py'] ?? null, $d['py']);
        // Rilis 127: nama lapis, ditulis hanya bila ada di masukan (data lama tidak berubah). Teks polos, satu baris, dipangkas.
        if (array_key_exists('name', $item)) {
            $out['name'] = self::layerName($item['name']);
        }

        return $out;
    }

    /** Nama lapis: teks polos (tanpa tag, tanpa kontrol/baris baru), spasi dirapikan, maksimal NAME_MAX huruf. */
    public static function layerName(mixed $v): string
    {
        if (! is_scalar($v)) {
            return '';
        }
        $t = strip_tags((string) $v);
        $t = trim(preg_replace('/[\p{C}\s]+/u', ' ', $t) ?? '');

        return mb_strlen($t) > self::NAME_MAX ? rtrim(mb_substr($t, 0, self::NAME_MAX)) : $t;
    }

    /** Isi berkas SVG mentah dari media_id: null bila media tidak ada / bukan SVG / tidak terbaca. Hasil diingat selama satu permintaan. */
    public static function load(int $mediaId): ?string
    {
        if (array_key_exists($mediaId, self::$raw)) {
            return self::$raw[$mediaId];
        }
        $text = null;

        try {
            if (class_exists(\App\Models\Media::class) && ($m = \App\Models\Media::query()->find($mediaId)) !== null) {
                $path = (string) $m->getAttribute('path');
                $mime = strtolower((string) $m->getAttribute('mime_type'));
                $isSvg = str_ends_with(strtolower($path), '.svg') || $mime === 'image/svg+xml';
                if ($isSvg && $path !== '' && !str_contains($path, '..')) {
                    try {
                        $got = \Illuminate\Support\Facades\Storage::disk((string) $m->getAttribute('disk'))->get($path);
                        $text = is_string($got) && $got !== '' ? $got : null;
                    } catch (\Throwable) {
                        $text = null;
                    }
                    if ($text === null && function_exists('public_path')) {
                        // landing produksi: disk 'public' tidak menunjuk folder berkas; berkasnya di public/storage milik landing sendiri
                        $file = public_path('storage/' . ltrim($path, '/'));
                        $got = is_file($file) ? @file_get_contents($file, false, null, 0, SvgSanitizer::MAX_BYTES + 1) : false;
                        $text = is_string($got) && $got !== '' ? $got : null;
                    }
                }
            }
        } catch (\Throwable $e) {
            if (function_exists('report')) {
                report($e);
            }
            $text = null;
        }

        return self::$raw[$mediaId] = $text;
    }

    /** Pengaturan hiasan + awalan id unik -> HTML pembungkus hiasan (satu lapis); '' bila SVG tidak terbaca / tidak lolos penyaring. */
    public static function html(array $orn, string $idPrefix, ?callable $loader = null): string
    {
        $inner = self::layerHtml($orn, $idPrefix, $loader);

        return $inner === '' ? '' : '<div class="ysbh-orn" aria-hidden="true">' . $inner . '</div>';
    }

    /**
     * Rilis 121: semua lapis seksi dalam SATU pembungkus .ysbh-orn (urutan DOM = urutan tumpukan: lapis terakhir paling depan). Satu pembungkus
     * menjaga aturan CSS ".ysbh-orn+*" (isi seksi di atas hiasan) tetap berlaku. Awalan id: lapis dasar "o{media}s{seksi}-" (sama seperti
     * sebelum rilis 121), lapis ke-n "o{media}s{seksi}l{n}-", sehingga berkas yang sama di dua lapis tidak bertabrakan id. '' bila tak satu pun tercetak.
     *
     * @param list<array> $layers hasil layersFromData
     */
    public static function stack(array $layers, int|string $sectionIndex, ?callable $loader = null): string
    {
        $inner = '';
        foreach (array_values($layers) as $i => $orn) {
            $inner .= self::layerHtml($orn, 'o' . (int) $orn['media_id'] . 's' . $sectionIndex . ($i > 0 ? 'l' . $i : '') . '-', $loader);
        }

        return $inner === '' ? '' : '<div class="ysbh-orn" aria-hidden="true">' . $inner . '</div>';
    }

    /** Satu lapis TANPA pembungkus .ysbh-orn ('' bila SVG tidak terbaca / tidak lolos penyaring). */
    private static function layerHtml(array $orn, string $idPrefix, ?callable $loader = null): string
    {
        $raw = ($loader ?? self::$loaderOverride ?? [self::class, 'load'])((int) $orn['media_id']);
        $clean = is_string($raw) ? SvgSanitizer::clean($raw, $idPrefix, (string) $orn['color']) : null;
        if ($clean === null) {
            return '';
        }

        $ratio = rtrim(rtrim(number_format(max(0.02, min(50.0, (float) $clean['ratio'])), 4, '.', ''), '0'), '.');
        $edge = $orn['edge'] === 'tepi';
        $penuh = $orn['size'] === 'penuh';
        $css = [];
        $tx = $ty = '0';
        if ($penuh) {
            // Rilis 123: "Selebar seksi" = selebar patokan (tepi layar / batas isi). Posisi horizontal menentukan SISI MANA yang dipertahankan
            // bila gambar terpaksa dipotong di layar sempit (Kiri = sisi kiri tampil, Kanan = sisi kanan tampil, Tengah = dipotong sama banyak).
            $css[] = 'left:0';
            $css[] = 'justify-content:' . ['kiri' => 'flex-start', 'tengah' => 'center', 'kanan' => 'flex-end'][$orn['x']];
        } elseif ($orn['x'] === 'kiri') {
            $css[] = 'left:0';
            $tx = $edge ? '-' . self::EDGE_SHIFT . '%' : '0';
        } elseif ($orn['x'] === 'kanan') {
            $css[] = 'right:0';
            $tx = $edge ? self::EDGE_SHIFT . '%' : '0';
        } else {
            $css[] = 'left:50%';
            $tx = '-50%';
        }
        if ($orn['y'] === 'atas') {
            $css[] = 'top:0';
            $ty = $edge ? '-' . self::EDGE_SHIFT . '%' : '0';
        } elseif ($orn['y'] === 'bawah') {
            $css[] = 'bottom:0';
            $ty = $edge ? self::EDGE_SHIFT . '%' : '0';
        } else {
            $css[] = 'top:50%';
            $ty = '-50%';
        }
        // Rilis 123: kotak MENGIKUTI GAMBAR (bukan kotak yang lebih besar dari gambarnya). Satuan cqw/cqh = lebar/tinggi patokan
        // (.ysbh-orn atau .ysbh-orn-box adalah container). Dulu tinggi ditetapkan lalu lebar dijepit max-width, sehingga untuk bentuk lebar
        // kotaknya lebih tinggi daripada gambar: pergeseran "Terpotong di tepi" menenggelamkan gambar dan titik putar meleset.
        $fit = '';
        $inStyle = '';
        if ($penuh) {
            // tinggi = lebar / rasio, tetapi tidak kurang dari tinggi minimum (ponsel: lanskap 1440:300 hanya ~80 px). Bila kurang, gambar
            // diperbesar dan sisi kiri-kanannya terpotong sama banyak; dasar tetap menempel (kotak dalam lebih lebar daripada kotak luar).
            $css[] = 'width:100cqw';
            $css[] = "height:min(max(calc(100cqw / {$ratio}),min(" . self::FULL_MIN_PX . 'px,' . self::FULL_MIN_PCT . 'cqh)),100cqh)';
            $fit = ' ysbh-orn-fit';
            $inStyle .= "aspect-ratio:{$ratio};";
        } else {
            [$p, $vh, $px] = self::SIZES[$orn['size']];
            $css[] = "width:min(100cqw,calc(min({$p}cqh,{$vh}vh,{$px}px)*{$ratio}))";
            $css[] = 'aspect-ratio:' . $ratio;
        }
        $css[] = "transform:translate({$tx},{$ty})";
        $css[] = 'opacity:' . rtrim(rtrim(number_format($orn['opacity'] / 100, 2, '.', ''), '0'), '.');
        if ($orn['color'] !== 'asli') {
            $css[] = '--orn-a:' . $orn['c1'];
            $css[] = '--orn-b:' . $orn['c2'];
            $css[] = 'color:var(--orn-a)';
        }
        $motion = self::MOTION_CLASS[$orn['motion']];
        if ($orn['pivot'] === 'kustom') {
            // poros rotasi dalam % lebar/tinggi GAMBAR (kotak dalam = gambar)
            $inStyle .= 'transform-origin:' . self::num($orn['px']) . '% ' . self::num($orn['py']) . '%;';
        }
        // Rilis 108: perataan di dalam kotak mengikuti posisinya. Sejak rilis 123 kotaknya sudah seukuran gambar, jadi tidak ada ruang sisa;
        // dipertahankan agar keluaran tidak berubah bagi yang membandingkan.
        $align = ['kiri' => 'xMin', 'tengah' => 'xMid', 'kanan' => 'xMax'][$orn['x']] . ['atas' => 'YMin', 'tengah' => 'YMid', 'bawah' => 'YMax'][$orn['y']];
        $svg = str_replace('preserveAspectRatio="xMidYMid meet"', 'preserveAspectRatio="' . $align . ' meet"', $clean['svg']);

        $pos = '<div class="ysbh-orn-pos' . $fit . '" style="' . implode(';', $css) . '">'
            . '<div class="ysbh-orn-in' . ($motion !== '' ? ' ' . $motion : '') . '"' . ($inStyle !== '' ? ' style="' . $inStyle . '"' : '') . '>' . $svg . '</div></div>';

        // Rilis 109: patokan "Batas isi" = kotak selebar kolom isi (max-w-7xl dengan bantalan yang sama dengan blok) di tengah seksi;
        // hiasan menempel pada kotak itu, bukan pada tepi layar. Pemotongnya tetap pembungkus seukuran seksi.
        return $orn['anchor'] === 'isi' ? '<div class="ysbh-orn-box">' . $pos . '</div>' : $pos;
    }

    /** <style> kecil yang berdiri sendiri (tidak bergantung pada app.css atau pemindai Tailwind); dicetak bersama tiap hiasan, ganda tidak berbahaya. */
    public static function css(): string
    {
        return '<style>'
            . '.ysbh-orn{position:absolute;top:0;right:0;bottom:0;left:0;overflow:hidden;pointer-events:none;z-index:0;container-type:size}'
            . '.ysbh-orn+*{position:relative;z-index:1}'
            . '.ysbh-orn-box{position:absolute;top:0;bottom:0;left:50%;transform:translateX(-50%);width:min(100% - 2rem,78rem);container-type:size}'
            . '@media (min-width:640px){.ysbh-orn-box{width:min(100% - 3rem,77rem)}}'
            . '@media (min-width:1024px){.ysbh-orn-box{width:min(100% - 4rem,76rem)}}'
            . '.ysbh-orn-pos{position:absolute}'
            . '.ysbh-orn-in{width:100%;height:100%}'
            . '.ysbh-orn-fit{display:flex}'
            . '.ysbh-orn-fit>.ysbh-orn-in{flex:none;width:auto;height:100%}'
            . '.ysbh-orn-in svg{display:block;width:100%;height:100%;overflow:visible}'
            . '.ysbh-orn-spin-slow{animation:ysbh-orn-spin 120s linear infinite}'
            . '.ysbh-orn-spin{animation:ysbh-orn-spin 40s linear infinite}'
            . '.ysbh-orn-float{animation:ysbh-orn-float 7s ease-in-out infinite}'
            . '@keyframes ysbh-orn-spin{to{transform:rotate(360deg)}}'
            . '@keyframes ysbh-orn-float{0%,100%{transform:translateY(-3%)}50%{transform:translateY(3%)}}'
            . '@media (prefers-reduced-motion:reduce){.ysbh-orn-in{animation:none!important}}'
            . '</style>';
    }
}
