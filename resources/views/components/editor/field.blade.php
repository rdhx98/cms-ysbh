{{--
  <x-editor.field> — gambar satu App\Editor\Field sebagai kontrol yang tepat.
  Satu-satunya tempat yang memetakan "tipe field" -> komponen. Menambah jenis kontrol = tambah satu @case di sini.

  prefix: HANYA di dalam daftar berulang. Ungkapan JavaScript untuk path item, mis. "'data.buttons.' + i" (i = indeks item).
          Path tiap kontrol menjadi  prefix + '.kunci'  dan dievaluasi di dalam x-for, jadi mengikuti indeks item.
--}}
@props(['field', 'locales' => ['id', 'en'], 'prefix' => null])

@php
  /** @var \App\Editor\Field $field */
  $x = $field->extra;
  $key = $field->key;
  $relExpr = \App\Editor\Rel::item($prefix, $key); // null di inspektur biasa (path statis)

  $whenExpr = null;
  $whenRelJs = null;
  if ($field->when) {
      [$whenKey, $whenVal] = $field->when;
      $whenExpr = is_bool($whenVal)
          ? ($whenVal ? '!! v' : '! v')
          : (is_array($whenVal) ? 'isAny(' . \Illuminate\Support\Js::from(array_values($whenVal)) . ')' : 'is(' . \Illuminate\Support\Js::from($whenVal) . ')');
      $whenRelJs = \App\Editor\Rel::js($whenKey, \App\Editor\Rel::item($prefix, $whenKey));
  }
  // Syarat tambahan (Field::withAnd, rilis 74): pembungkus luar dengan syaratnya sendiri.
  $andExpr = null;
  $andRelJs = null;
  if (! empty($x['and'])) {
      [$andKey, $andVal] = $x['and'];
      $andExpr = is_bool($andVal)
          ? ($andVal ? '!! v' : '! v')
          : (is_array($andVal) ? 'isAny(' . \Illuminate\Support\Js::from(array_values($andVal)) . ')' : 'is(' . \Illuminate\Support\Js::from($andVal) . ')');
      $andRelJs = \App\Editor\Rel::js($andKey, \App\Editor\Rel::item($prefix, $andKey));
  }
@endphp

@if ($andExpr)
<div class="contents" x-data="wireField(null, {!! $andRelJs !!}, null, false)" x-show="{{ $andExpr }}" x-cloak>
@endif
<div
  class="contents"
  @if ($whenExpr)
    x-data="wireField(null, {!! $whenRelJs !!}, {{ \Illuminate\Support\Js::from($x['when_default'] ?? null) }}, false)"
    x-show="{{ $whenExpr }}"
    x-cloak
  @endif
>
  @switch($field->type)
    @case('segmented')
      <x-editor.segmented :rel="$key" :rel-expr="$relExpr" :label="$field->label" :options="$field->options" :default="$field->default" :compact="$x['compact'] ?? false" :live="$x['live'] ?? null" />
      @break

    @case('swatches')
      <x-editor.swatches :rel="$key" :rel-expr="$relExpr" :label="$field->label" :options="$field->options" :default="$field->default" :mode="$x['mode'] ?? 'bg'" />
      @break

    @case('select')
      <x-editor.select :rel="$key" :rel-expr="$relExpr" :label="$field->label" :options="$field->options" :default="$field->default" :font="$x['font'] ?? false" />
      @break

    @case('icon')
      <x-editor.icon-picker :rel="$key" :rel-expr="$relExpr" :label="$field->label" :default="$field->default" :clearable="$x['clearable'] ?? false" />
      @break

    @case('glyphs')
      <x-editor.glyphs :rel="$key" :rel-expr="$relExpr" :label="$field->label" :options="$field->options" :default="$field->default" :mode="$x['mode'] ?? 'one'" />
      @break

    @case('toggle')
      <x-editor.toggle :rel="$key" :rel-expr="$relExpr" :label="$field->label" :default="(bool) $field->default" :live="$x['live'] ?? null" />
      @break

    @case('togglemedia')
      <x-editor.toggle-media :rel="$key" :rel-expr="$relExpr" :media-rel="$x['media'] ?? ''" :media-rel-expr="\App\Editor\Rel::item($prefix, $x['media'] ?? '')" :label="$field->label" :default="(bool) $field->default" :accept="$x['accept'] ?? 'image'" :button="$x['button'] ?? 'Pilih berkas dari File Manager'" class="w-full" />
      @break

    @case('column-shares')
      <x-editor.column-shares class="w-full" />
      @break

    @case('i18n')
      <x-editor.i18n :rel="$key" :rel-expr="$relExpr" :label="$field->label" :locales="$locales" :multi="$x['multi'] ?? false" :rows="$x['rows'] ?? 3" :maxlength="$x['max'] ?? null" :counter="$x['max'] ?? null" class="w-full" />
      @break

    @case('rich')
      <x-editor.rich :rel="$key" :rel-expr="$relExpr" :label="$field->label" :locales="$locales" :multi="$x['multi'] ?? false" :align="$x['align'] ?? false" class="w-full" />
      @break

    @case('text')
      <x-editor.text :rel="$key" :rel-expr="$relExpr" :label="$field->label" :placeholder="$x['placeholder'] ?? ''" :maxlength="$x['maxlength'] ?? null" :upper="$x['upper'] ?? false" :slug="$x['slug'] ?? false" :type="$x['type'] ?? 'text'" :max="$x['max'] ?? null" :step="$x['step'] ?? null" class="w-full" />
      @break

    @case('media')
      <x-editor.media :rel="$key" :rel-expr="$relExpr" :label="$x['button'] ?? 'Jelajahi File Manager'" :accept="$x['accept'] ?? 'image'" class="w-full" />
      @break

    @case('link')
      <x-editor.link :rel="$key" :rel-expr="$relExpr" :label="$field->label" class="w-full" />
      @break

    @case('urllink')
      <x-editor.url-link :rel="$key" :rel-expr="$relExpr" :label="$field->label" class="w-full" />
      @break

    @case('picker')
      <x-editor.picker :rel="$key" :rel-expr="$relExpr" :label="$field->label" :kind="$x['kind'] ?? 'article'" :max="$x['max'] ?? 6" :placeholder="$x['placeholder'] ?? 'Cari…'" :hint="$x['hint'] ?? ''" class="w-full" />
      @break

    @case('repeater')
      <x-editor.repeater :field="$field" :locales="$locales" class="w-full" />
      @break
  @endswitch
</div>
@if ($andExpr)
</div>
@endif
