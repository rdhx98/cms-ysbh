<?php

namespace App\Editor;

/**
 * Satu kontrol di inspektur. `key` adalah path RELATIF terhadap node yang sedang difokus,
 * mis. "data.style.size" -> content.{blockId}.data.style.size  (atau path elemen di dalam kartu).
 */
final class Field
{
    /** Tipe yang digambar di panel gaya (sebaris), sisanya satu baris penuh. */
    public const INLINE = ['segmented', 'swatches', 'select', 'icon', 'toggle', 'glyphs'];

    public function __construct(
        public readonly string $type,
        public readonly string $key,
        public readonly string $label,
        public readonly array $options = [],
        public readonly mixed $default = null,
        /** [key, nilai]: kontrol hanya tampil bila nilai di `key` cocok (bool = truthy/falsy; larik = salah satu dari nilai-nilai itu). */
        public readonly ?array $when = null,
        public readonly array $extra = [],
    ) {
    }

    /** Syarat tambahan [key, nilai] (format sama dengan `when`): kontrol tampil bila `when` DAN syarat ini terpenuhi (rilis 74). */
    public function withAnd(array $cond): self
    {
        return new self($this->type, $this->key, $this->label, $this->options, $this->default, $this->when, $this->extra + ['and' => $cond]);
    }

    /**
     * Rilis 138: nilai yang dipakai syarat `when` selama kunci pengendalinya belum ada di data (mis. blok lama yang disimpan sebelum
     * kunci itu ada). Tanpa ini syarat membaca "kosong" dan kontrolnya tersembunyi, padahal sakelar pengendalinya TAMPIL menyala
     * (sakelar memakai nilai bawaan, syarat tidak). Hanya menulis extra['when_default'] bila diminta; definisi lama tidak berubah.
     */
    public function whenDefault(mixed $value): self
    {
        return new self($this->type, $this->key, $this->label, $this->options, $this->default, $this->when, $this->extra + ['when_default' => $value]);
    }

    public static function segmented(string $key, string $label, array $options, mixed $default = null, ?array $when = null, array $extra = []): self
    {
        return new self('segmented', $key, $label, $options, $default, $when, $extra);
    }

    /** $mode: bg | text | preview | hex (lihat <x-editor.swatches>) */
    public static function swatches(string $key, string $label, array $options, mixed $default = null, string $mode = 'bg', ?array $when = null): self
    {
        return new self('swatches', $key, $label, $options, $default, $when, ['mode' => $mode]);
    }

    public static function select(string $key, string $label, array $options, mixed $default = null, ?array $when = null, array $extra = []): self
    {
        return new self('select', $key, $label, $options, $default, $when, $extra);
    }

    public static function icon(string $key, string $label, string $default = 'box', bool $clearable = false): self
    {
        return new self('icon', $key, $label, [], $default, null, ['clearable' => $clearable]);
    }

    /**
     * Daftar item berulang (tombol, pertanyaan FAQ, ...). $fields = kontrol per item (key RELATIF terhadap item),
     * $itemDefaults = nilai satu item baru ("@id" = ID baru, "@locales" = peta bahasa kosong).
     *
     * @param Field[] $fields
     */
    public static function repeater(string $key, string $label, array $fields, array $itemDefaults, int $max = 12, string $itemLabel = 'Item', ?array $when = null, ?array $stack = null): self
    {
        // $when (rilis 121): daftar hanya tampil bila syarat [key, nilai] terpenuhi (format sama dengan kontrol lain)
        // $stack (rilis 122): urutan item = urutan TUMPUKAN. [front, back, hint]: tiap item diberi tanda "paling depan" / "paling belakang" (hanya bila
        // item lebih dari satu), ditambah satu kalimat petunjuk di bawah judul daftar; tombol naik/turun diberi judul sesuai arah tumpukan.
        $extra = ['fields' => $fields, 'defaults' => $itemDefaults, 'max' => $max, 'itemLabel' => $itemLabel];
        if ($stack !== null) {
            $extra['stack'] = $stack;
        }

        return new self('repeater', $key, $label, [], null, $when, $extra);
    }

    /** Tautan: jenis (halaman, artikel, berkas, URL, telepon, surel, anchor) + tujuannya. Nilai: {kind, ref, ref_label, media_id, url, new_tab}. */
    public static function link(string $key, string $label, ?array $when = null): self
    {
        return new self('link', $key, $label, [], null, $when);
    }

    /**
     * Tautan yang disimpan sebagai SATU teks (bukan objek): `internal://page|article/{slug}` atau alamat luar (https://…, /jalur).
     * Dipakai tempat yang sudah menyimpan teks (mis. tautan seluruh kartu di Kartu Builder), jadi data lama tetap terbaca.
     * Nama tujuan yang dipilih disimpan di saudaranya "{key}_label" (hanya tampilan; tidak pernah dipakai sebagai href).
     */
    public static function urlLink(string $key, string $label): self
    {
        return new self('urllink', $key, $label);
    }

    /** Teks per bahasa: key menunjuk ke objek {id, en}. */
    /**
     * Rilis 137: $max (opsional) = batas karakter per bahasa: kotak memasang maxlength dan penghitung "n/max", jadi pemotongan oleh
     * pembersih di server tidak lagi diam-diam. Tanpa $max kunci 'max' TIDAK ditulis (definisi lama persis sama).
     */
    public static function i18n(string $key, string $label, bool $multi = false, int $rows = 3, ?array $when = null, ?int $max = null): self
    {
        $extra = ['multi' => $multi, 'rows' => $rows];
        if ($max !== null && $max > 0) {
            $extra['max'] = $max;
        }

        return new self('i18n', $key, $label, [], null, $when, $extra);
    }

    /**
     * Teks kaya (HTML dari Tiptap) per bahasa. <x-editor.rich> memasang SATU Tiptap aktif per bahasa untuk blok yang difokus
     * (resources/js/rich-field.js, rilis 31). multi = false: judul satu baris (disimpan tanpa <p>); true: paragraf (HTML Tiptap).
     * HTML tersimpan yang tidak bisa diwakili Tiptap tanpa kehilangan isi (tabel, gambar, ...) tetap hanya-baca.
     */
    public static function rich(string $key, string $label, bool $multi = false, bool $align = false): self
    {
        // align (rilis 33): toolbar Judul menampilkan rata teks, ditulis ke data.align milik blok (Judul tidak punya <p> untuk menyimpannya)
        return new self('rich', $key, $label, [], null, null, ['multi' => $multi, 'align' => $align]);
    }

    /**
     * Tombol berhuruf/simbol (rilis 69). $options = [{value, glyph, title, class?}].
     *   mode 'one'  : satu nilai teks; klik tombol yang sedang aktif = kembali ke $default (mis. "AA aa Aa": klik lagi = huruf normal)
     *   mode 'many' : nilai = larik; tiap tombol menyala/mati sendiri (miring, garis bawah, coret)
     */
    public static function glyphs(string $key, string $label, array $options, string $mode = 'one', mixed $default = null, ?array $when = null): self
    {
        return new self('glyphs', $key, $label, $options, $default, $when, ['mode' => $mode === 'many' ? 'many' : 'one']);
    }

    /** $default = keadaan yang tampil selama kunci belum ada di data (rilis 100: "Bayangan" gambar menyala bila penulis belum memilih). */
    public static function toggle(string $key, string $label, ?array $when = null, bool $default = false): self
    {
        return new self('toggle', $key, $label, [], $default, $when);
    }

    /**
     * Keterangan lebar kolom (rilis 100): persen tiap kolom dan peringatan kolom sempit di mode Kustom; juga mengembalikan pola ke
     * "sama rata" saat jumlah kolom berganti. Menunjuk data.col_ratio.
     */
    public static function columnShares(): self
    {
        return new self('column-shares', 'data.col_ratio', '', [], null, null);
    }

    public static function text(string $key, string $label, array $extra = [], ?array $when = null): self
    {
        return new self('text', $key, $label, [], null, $when, $extra);
    }

    /** Tombol File Manager; key menunjuk ke objek konten ({url, media_id, alt_text}). */
    public static function media(string $key, string $label, string $accept = 'image', ?array $when = null, ?string $button = null): self
    {
        return new self('media', $key, $label, [], null, $when, ['accept' => $accept] + ($button !== null ? ['button' => $button] : []));
    }

    /**
     * Rilis 138: SATU BARIS sakelar (toggle) + tombol File Manager. Sakelar mati = tombol ikut mati (redup, tak bisa diklik).
     * `key` = path sakelar (boolean); `mediaKey` = path objek berkas ({media_id, url, alt_text}), keduanya RELATIF. `default` = keadaan sakelar
     * selama kuncinya belum ada di data (blok lama). Bukan tipe sebaris: digambar di alur isi, tidak di kartu sakelar bawah panel.
     */
    public static function toggleMedia(string $key, string $label, string $mediaKey, string $accept = 'image', bool $default = false, ?string $button = null, ?array $when = null): self
    {
        return new self('togglemedia', $key, $label, [], $default, $when, ['media' => $mediaKey, 'accept' => $accept] + ($button !== null ? ['button' => $button] : []));
    }

    /**
     * Daftar pilihan dari basis data (kategori / artikel) yang dicari dengan mengetik. Nilai: [{id, label}] (urut sesuai pilihan).
     * $kind = "category" | "article" (aksi server searchLinkTargets); $max = jumlah pilihan paling banyak.
     */
    public static function picker(string $key, string $label, string $kind, int $max = 6, ?array $when = null, string $placeholder = 'Cari…', string $hint = ''): self
    {
        return new self('picker', $key, $label, [], [], $when, ['kind' => $kind, 'max' => $max, 'placeholder' => $placeholder, 'hint' => $hint]);
    }

    public function isInline(): bool
    {
        return in_array($this->type, self::INLINE, true);
    }

    /** Nilai-nilai yang sah untuk kontrol berpilihan; null untuk kontrol bebas. */
    public function allowedValues(): ?array
    {
        return in_array($this->type, ['segmented', 'swatches', 'select'], true)
            ? Options::values($this->options)
            : null;
    }
}
