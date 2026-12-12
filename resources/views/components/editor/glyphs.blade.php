{{--
  <x-editor.glyphs> — deretan tombol berhuruf (rilis 69), mis. "AA aa Aa" untuk huruf besar/kecil dan "I U S" untuk miring/garis bawah/coret.
  options : [{value, glyph | icon, title, class?}]  (glyph = teks pendek; class = kelas tampilan huruf; icon = salah satu: align-left, align-center, align-right, align-justify; rilis 72; rilis 137: col-top|middle|bottom|stretch, content-left|center|right|stretch)
  mode    : one  = satu nilai; klik tombol yang sedang aktif mengembalikan ke `default` (menghapus pilihan)
            many = nilai berupa larik; tiap tombol menyala/mati sendiri
  default : nilai "tidak ada pilihan" (mode one: mis. normal-case; mode many: larik kosong)
  path ATAU rel (relExpr di dalam daftar berulang), seperti kontrol lain.
--}}
@props(['path' => null, 'rel' => null, 'relExpr' => null, 'options' => [], 'label' => null, 'default' => null, 'mode' => 'one', 'live' => null])

@php
  // Ikon garis sederhana (viewBox 24x24) untuk tombol bergambar: opsi memakai 'icon' => nama, bukan 'glyph' => teks.
  $paths = [
    'align-left' => 'M4 6h16M4 12h10M4 18h14',
    'align-center' => 'M4 6h16M7 12h10M5 18h14',
    'align-right' => 'M4 6h16M10 12h10M6 18h14',
    'align-justify' => 'M4 6h16M4 12h16M4 18h16',
    // Rilis 137: posisi vertikal kolom (garis = tepi kartu, kotak = kolom) dan rata horizontal isi (garis = tepi kolom, batang = isi)
    'col-top' => 'M4 4h16M9 8h6v9H9z',
    'col-middle' => 'M4 12h16M9 7h6v10H9z',
    'col-bottom' => 'M4 20h16M9 7h6v9H9z',
    'col-stretch' => 'M4 4h16M4 20h16M9 7h6v10H9z',
    'content-left' => 'M4 4v16M8 7h10v4H8zM8 14h6v4H8z',
    'content-center' => 'M12 4v16M7 7h10v4H7zM9 14h6v4H9z',
    'content-right' => 'M20 4v16M6 7h10v4H6zM10 14h6v4h-6z',
    'content-stretch' => 'M4 4v16M20 4v16M7 7h10v4H7zM7 14h10v4H7z',
  ];
  $isLive = $live ?? ! config('cms.editor.defer_style_sync', false);
  $many = $mode === 'many';
@endphp

<div x-data="wireField(@js($path), {!! \App\Editor\Rel::js($rel, $relExpr ?? null) !!}, @js($default), @js($isLive))" data-glyphs="{{ $many ? 'many' : 'one' }}" {{ $attributes->class('flex flex-col gap-1.5') }}>
  @if ($label)
    <span class="text-xxs font-bold text-gray-700 uppercase">{{ $label }}</span>
  @endif

  <div class="flex w-fit items-center rounded-md bg-gray-200 p-0.5 shadow-inner" role="group" @if ($label) aria-label="{{ $label }}" @endif>
    @foreach ($options as $o)
      <button
        type="button"
        title="{{ $o['title'] ?? ($o['glyph'] ?? '') }}"
        aria-label="{{ $o['title'] ?? ($o['glyph'] ?? '') }}"
        @if ($many)
          x-on:click="flip(@js($o['value']))"
          x-bind:aria-pressed="has(@js($o['value']))"
          x-bind:class="has(@js($o['value'])) ? 'bg-white text-foresty shadow-sm ring-1 ring-gray-200' : 'text-gray-500 hover:bg-gray-100 hover:text-gray-700'"
        @else
          x-on:click="pick(@js($o['value']), @js($default))"
          x-bind:aria-pressed="is(@js($o['value']))"
          x-bind:class="is(@js($o['value'])) ? 'bg-white text-foresty shadow-sm ring-1 ring-gray-200' : 'text-gray-500 hover:bg-gray-100 hover:text-gray-700'"
        @endif
        class="flex h-7 min-w-8 items-center justify-center rounded px-1.5 text-xs font-bold outline-none transition-all"
      >
        @if (isset($o['icon'], $paths[$o['icon']]))
          <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="{{ $paths[$o['icon']] }}" /></svg>
        @else
          <span class="{{ $o['class'] ?? '' }}">{{ $o['glyph'] ?? '' }}</span>
        @endif
      </button>
    @endforeach
  </div>
</div>
