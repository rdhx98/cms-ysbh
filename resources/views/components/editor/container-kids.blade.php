{{--
  <x-editor.container-kids> — daftar isi panel kontainer (rilis 65). Dipasang BlockRegistry lewat BlockType::$component pada Grup Langkah
  ("Isi langkah": satu baris per langkah) dan Kolom (satu kelompok per kolom, berisi blok-bloknya). Klik baris = masuk ke panel blok itu;
  breadcrumb memakai baris yang sama sebagai asal (disorot dan digulir ke tampilan). Data dibaca dari state ($wire.content), jadi ikut
  berubah seketika setelah tambah/hapus/pindah di outline. Menambah blok tetap lewat outline.
  Rilis 134: blok Kolom: tombol ‹ › di judul tiap kolom menukar kolom dengan tetangganya (isi dan lebar ikut).
--}}
@props(['locales' => ['id', 'en']])

@php
  // Rilis 141: renderer Grup Langkah milik proyek lebih lama dari panel? (hanya dihitung bila panel ini dipakai; murah: membaca satu berkas)
  $stepCheck = \App\Editor\StepRendererCheck::status();
@endphp

<div x-data="containerKids(@js(collect(\App\Editor\BlockRegistry::all())->map(fn ($d) => $d->label)->all()), @js(! config('cms.editor.defer_style_sync', false)))" {{ $attributes->class('flex flex-col gap-3') }} data-container-kids>
  {{-- Rilis 141: peringatan renderer Grup Langkah lama (poros Bawah/Tengah, balik urutan, titik + label di horizontal, font/ukuran tidak tampil) --}}
  <template x-if="kind === 'step-group' && {{ $stepCheck['ok'] ? 'false' : 'true' }}">
    <div class="rounded-lg border border-amber-300 bg-amber-50 px-2.5 py-2 text-[11px] leading-relaxed text-amber-900" role="note" data-step-renderer-warning>
      <b>Renderer Grup Langkah di proyek ini versi lama</b>
      ({{ $stepCheck['path'] === null ? 'berkas tidak ditemukan' : ($stepCheck['version'] > 0 ? 'rilis ' . $stepCheck['version'] : 'tanpa penanda rilis') }}; panel ini butuh rilis {{ $stepCheck['need'] }}).
      Pengaturan di bawah tersimpan, tetapi tampilan <b>Horizontal</b> (poros Bawah/Tengah, balik urutan, titik + label) dan font/ukuran angka dan label tidak akan berubah.
      Salin <code class="rounded bg-white px-1">opsional/render-step-group/step-group.blade.php</code> ke
      <code class="rounded bg-white px-1">resources/views/components/blocks/render/</code> di <b>CMS dan landing</b>, lalu
      <code class="rounded bg-white px-1">php artisan view:clear</code> dan <code class="rounded bg-white px-1">npm run build</code>.
    </div>
  </template>
  <template x-for="z in zones" x-bind:key="z.key">
    <div class="flex flex-col gap-1.5" x-bind:data-kzone="z.key">
      <div class="flex items-center gap-1">
        <span
          class="text-[10px] font-extrabold tracking-widest uppercase"
          x-bind:class="isViaZone(z.key) ? 'text-forest' : 'text-gray-400'"
          x-text="z.title + (z.hidden ? ' (tersembunyi)' : '')"
        ></span>
        {{-- Rilis 134: geser kolom (blok Kolom): isi dan lebarnya ikut berpindah --}}
        <span x-show="kind === 'multi-columns' && ! z.hidden" x-cloak class="ml-auto inline-flex items-center gap-0.5" data-col-move>
          <button
            type="button"
            x-on:click="moveCol(z, -1)"
            x-bind:disabled="! z.canLeft"
            title="Geser kolom ke kiri"
            aria-label="Geser kolom ke kiri"
            data-col-move-left
            class="hover:bg-sage-soft hover:text-foresty inline-flex h-5 w-5 items-center justify-center rounded text-gray-500 disabled:cursor-not-allowed disabled:opacity-30 disabled:hover:bg-transparent disabled:hover:text-gray-500"
          >
            <svg class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6" /></svg>
          </button>
          <button
            type="button"
            x-on:click="moveCol(z, 1)"
            x-bind:disabled="! z.canRight"
            title="Geser kolom ke kanan"
            aria-label="Geser kolom ke kanan"
            data-col-move-right
            class="hover:bg-sage-soft hover:text-foresty inline-flex h-5 w-5 items-center justify-center rounded text-gray-500 disabled:cursor-not-allowed disabled:opacity-30 disabled:hover:bg-transparent disabled:hover:text-gray-500"
          >
            <svg class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6" /></svg>
          </button>
        </span>
      </div>
      <p x-show="z.items.length === 0" class="rounded-lg bg-gray-50 px-3 py-2 text-[11px] leading-relaxed text-gray-400">
        Kosong. Tambahkan blok lewat outline di kiri.
      </p>
      <template x-for="it in z.items" x-bind:key="it.id">
        <div class="flex flex-col gap-1">
        <button
          type="button"
          x-bind:data-kid="it.id"
          x-on:click="open(it)"
          class="hover:border-forest hover:bg-sage-soft flex w-full items-center gap-2 rounded-lg border px-2.5 py-1.5 text-left transition-colors"
          x-bind:class="isVia(it.id) ? 'border-forest bg-sage-soft' : 'border-gray-200 bg-white'"
        >
          <span class="text-[11px] font-bold text-gray-700" x-text="it.label"></span>
          <span class="min-w-0 flex-1 truncate text-[10px] text-gray-400" x-text="it.hint"></span>
          <svg class="h-3 w-3 shrink-0 text-gray-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6" /></svg>
        </button>
        {{-- Rilis 74: label penanda langkah (dua bahasa; bahasa yang kosong memakai bahasa lain). Hanya untuk Grup Langkah. --}}
        <template x-if="kind === 'step-group'">
          <div class="flex flex-col gap-1 pl-2" data-step-label>
            @foreach ($locales as $lang)
              <div class="relative" x-show="$store.editor.showLang(@js($lang))">
                <span class="bg-sage-soft text-foresty pointer-events-none absolute top-1/2 left-1.5 -translate-y-1/2 rounded px-1 text-[9px] font-bold uppercase">{{ $lang }}</span>
                <input
                  type="text"
                  maxlength="60"
                  x-bind:placeholder="marker === 'dot' ? 'Label, mis. 2014–2015' : 'Angka otomatis (isi untuk menimpa)'"
                  x-bind:value="labelAt(it.id, @js($lang))"
                  x-on:input="setLabel(it.id, @js($lang), $event.target.value)"
                  class="focus:border-foresty focus:ring-foresty w-full rounded-md border-gray-200 py-1 pr-2 pl-7 text-xs shadow-sm transition-colors"
                />
              </div>
            @endforeach
          </div>
        </template>
        </div>
      </template>
    </div>
  </template>
</div>
