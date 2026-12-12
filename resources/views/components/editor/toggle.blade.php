{{--
  <x-editor.toggle> — sakelar (toggle) boolean. path ATAU rel. Rilis 141: tampil sebagai sakelar (role="switch"), bukan kotak centang;
  perilaku, atribut, dan nilai yang ditulis sama persis seperti sebelumnya (true / false lewat wireField), jadi semua Field::toggle ikut berubah rupa.
--}}
@props(['path' => null, 'rel' => null,
  'relExpr' => null, 'label' => null, 'live' => null, 'default' => false])

@php
  $isLive = $live ?? ! config('cms.editor.defer_style_sync', false);
@endphp

<label x-data="wireField(@js($path), {!! \App\Editor\Rel::js($rel, $relExpr ?? null) !!}, @js((bool) $default), @js($isLive))" {{ $attributes->class('flex cursor-pointer items-center gap-2') }} data-toggle>
  <span class="relative inline-flex shrink-0 items-center">
    <input
      type="checkbox"
      role="switch"
      x-bind:checked="!! v"
      x-on:change="set($event.target.checked)"
      class="peer sr-only"
      data-toggle-switch
    />
    <span class="h-4 w-7 rounded-full bg-gray-300 transition peer-checked:bg-foresty peer-focus-visible:ring-2 peer-focus-visible:ring-foresty peer-focus-visible:ring-offset-1"></span>
    <span class="pointer-events-none absolute top-0.5 left-0.5 h-3 w-3 rounded-full bg-white shadow transition peer-checked:translate-x-3"></span>
  </span>
  <span class="text-[10px] font-bold text-gray-500 uppercase">{{ $label }}</span>
</label>
