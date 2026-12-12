{{--
  <x-editor.toggle-media> — satu baris: sakelar (toggle) + tombol File Manager (rilis 138).
  Sakelar mati = tombol ikut mati (redup, tidak bisa diklik, aria-disabled). Berkas yang sudah dipilih tampil sebagai nama berkas di bawah baris,
  dengan tombol kecil "Hapus". Sakelar memakai nilai bawaan selama kuncinya belum ada di data (blok lama), jadi tombol dan sakelar selalu searah.

  rel / relExpr           : path sakelar (boolean), relatif terhadap node yang difokus (atau ungkapan indeks di dalam daftar berulang)
  mediaRel / mediaRelExpr : path objek berkas {media_id, url, alt_text}, relatif juga
  Logika: Alpine.data('toggleMedia') di resources/js/editor.js.
--}}
@props(['rel' => null, 'relExpr' => null, 'mediaRel' => '', 'mediaRelExpr' => null,
  'label' => null, 'default' => false, 'accept' => 'image', 'button' => 'Pilih berkas dari File Manager', 'live' => null])

@php
  $isLive = $live ?? ! config('cms.editor.defer_style_sync', false);
@endphp

<div
  x-data="toggleMedia({!! \App\Editor\Rel::js($rel, $relExpr ?? null) !!}, {!! \App\Editor\Rel::js($mediaRel, $mediaRelExpr ?? null) !!}, @js((bool) $default), @js($accept), @js($isLive))"
  data-toggle-media
  {{ $attributes->class('flex flex-col gap-1') }}
>
  @if ($label)
    <span class="text-xxs font-bold text-gray-700 uppercase">{{ $label }}</span>
  @endif
  <div class="flex items-center gap-2">
    <label class="relative inline-flex shrink-0 cursor-pointer items-center" x-bind:title="on ? 'Nyala' : 'Mati'">
      <input
        type="checkbox"
        role="switch"
        data-toggle-media-switch
        x-bind:checked="on"
        x-on:change="set($event.target.checked)"
        class="peer sr-only"
        aria-label="{{ $label }}"
      />
      <span class="h-5 w-9 rounded-full bg-gray-300 transition peer-checked:bg-foresty peer-focus-visible:ring-2 peer-focus-visible:ring-foresty peer-focus-visible:ring-offset-2"></span>
      <span class="pointer-events-none absolute top-0.5 left-0.5 h-4 w-4 rounded-full bg-white shadow transition peer-checked:translate-x-4"></span>
    </label>

    <button
      type="button"
      data-toggle-media-button
      x-on:click="choose()"
      x-bind:disabled="!on"
      x-bind:aria-disabled="!on ? 'true' : 'false'"
      class="hover:border-foresty hover:bg-sage-soft hover:text-foresty flex min-w-0 flex-1 items-center justify-center gap-2 rounded-lg border border-gray-300 bg-white px-3 py-2 text-xs font-bold text-gray-600 shadow-sm transition-colors disabled:cursor-not-allowed disabled:opacity-45 disabled:hover:border-gray-300 disabled:hover:bg-white disabled:hover:text-gray-600"
    >
      <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 20a2 2 0 0 0 2-2V8a2 2 0 0 0-2-2h-7.9a2 2 0 0 1-1.69-.9L9.6 3.9A2 2 0 0 0 7.93 3H4a2 2 0 0 0-2 2v13a2 2 0 0 0 2 2Z" /></svg>
      <span class="truncate">{{ $button }}</span>
    </button>
  </div>

  <div x-show="on && file" x-cloak class="flex items-center gap-2 rounded-lg bg-gray-50 px-2.5 py-1.5 text-[11px] text-gray-600" data-toggle-media-file>
    <span class="min-w-0 flex-1 truncate" x-text="file"></span>
    <button type="button" x-on:click="clear()" class="shrink-0 font-semibold text-gray-500 underline-offset-2 hover:text-red-600 hover:underline">Hapus</button>
  </div>
</div>
