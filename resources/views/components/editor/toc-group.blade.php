{{--
  <x-editor.toc-group> — kelompok "Daftar isi" di inspektur Judul dan Pemisah Seksi (rilis 126): sakelar "Tampilkan di daftar isi",
  judul daftar isi per bahasa (opsional), dan ID tautan (anchor). Anchor SATU untuk semua bahasa (alamat teknis di URL); yang
  diterjemahkan hanya label di daftar isi.

  Menyalakan sakelar memanggil server (setBlockToc): anchor kosong dibuat otomatis dari judul (EN lebih dulu), unik, lalu tidak berubah
  lagi walau judul diedit. Mematikan hanya menyembunyikan dari daftar isi; anchor tetap bisa menjadi tujuan tautan.
  Blok lama tanpa sakelar tetap mengikuti aturan lama: anchor terisi = masuk daftar isi (sakelar tampil menyala).
--}}
@props(['locales' => ['id', 'en'], 'anchor', 'panel' => null])

<div x-data="tocGroup(@js($panel))" data-toc-group class="flex flex-col gap-3 rounded-lg border border-gray-100 bg-gray-50 p-3">
  <span class="text-[10px] font-extrabold tracking-widest text-gray-400 uppercase">Daftar isi</span>

  <label class="flex cursor-pointer items-center gap-1.5">
    <input
      type="checkbox"
      data-toc-switch
      x-bind:checked="on"
      x-bind:disabled="busy"
      x-on:change="toggle($event.target.checked)"
      class="text-foresty focus:ring-foresty h-3.5 w-3.5 rounded border-gray-300"
    />
    <span class="text-[10px] font-bold text-gray-500 uppercase">Tampilkan di daftar isi</span>
  </label>

  <div x-show="on" x-cloak class="flex flex-col gap-1.5" data-toc-title>
    <x-editor.i18n rel="data.toc_title" label="Judul di daftar isi" :locales="$locales" placeholder="Kosong = memakai teks judul" class="w-full" />
    <p class="text-[10px] leading-relaxed text-gray-400">Hanya mengubah tulisan di daftar isi, per bahasa. Daftar isi hanya membaca blok tingkat atas (bukan yang di dalam Kolom atau Grup).</p>
  </div>

  <x-editor.field :field="$anchor" :locales="$locales" />
  <p x-show="dup" x-cloak data-anchor-dup class="rounded bg-amber-50 px-2 py-1 text-[10px] leading-relaxed font-semibold text-amber-700">
    Anchor ini juga dipakai blok lain. Tautan hanya akan menuju yang pertama; ganti salah satunya.
  </p>
  <p x-show="! dup" class="text-[10px] leading-relaxed text-gray-400">Satu untuk semua bahasa (huruf kecil dan tanda hubung). Dipakai sebagai alamat bagian ini (#nama) dan tujuan tautan.</p>
</div>
