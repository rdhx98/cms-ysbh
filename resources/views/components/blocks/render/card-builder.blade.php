@props (["data", "lang" => "id", "isPreview" => false])

@php
  $gridCols = $data["grid"]["cols"] ?? 3;
  $gridMargin = $data["grid"]["margin_bottom"] ?? "mb-8";
  $cards = $data["cards"] ?? [];
@endphp

<div
  class="grid grid-cols-1 md:grid-cols-{{ $gridCols }} gap-4 lg:gap-6 {{ $gridMargin }}"
>
  @foreach ($cards as $card)
    @php
      $container = $card["container"] ?? [];
      $bg = $container["bg"] ?? "bg-white";
      // Rilis 101: efek kaca (tembus pandang + blur) menggantikan warna latar; nilai tak dikenal = latar biasa.
      // Rilis 110: kekaburan (glass_blur: halus / sedang / kuat) dipilih terpisah; bawaan sedang.
      $glass = \App\Content\Blocks\ElementStyle::glass(
        $container["glass"] ?? null,
        $container["glass_blur"] ?? null,
      );
      if ($glass !== "") {
        $bg = $glass;
      }
      $borderWidth = $container["border_width"] ?? "border";
      $borderStyle = $container["border_style"] ?? "border-solid";
      $borderColor = $container["border_color"] ?? "border-gray-200";
      // Rilis 127: sudut kartu lewat daftar (pilihan panel = pilihan sudut tombol); nilai lama yang wajar tetap dihormati, selain itu bawaan lama rounded-[18px]
      $radius = \App\Content\Blocks\ElementStyle::cardRadius(
        $container["radius"] ?? null,
      );
      // Rilis 70: "Ruang Dalam" (semua sisi) + penimpaan samping / atas-bawah (pad_x, pad_y) dari daftar putih BoxPadding
      $padding = trim(
        ($container["padding"] ?? "p-4") .
          " " .
          \App\Content\Blocks\BoxPadding::classes($container),
      );
      $alignY = $container["align_y"] ?? "items-start";

      // Matikan efek hover dan link jika sedang di dalam Live Preview Editor
      $hover = $isPreview
        ? ""
        : $container["hover"] ??
          "hover:-translate-y-1 hover:shadow-md transition-all duration-300";
      $cardUrl = $isPreview ? "" : $container["url"] ?? ""; // Diubah namanya jadi $cardUrl agar tidak bentrok

      $columns = $card["layout"]["children"] ?? [];
      $totalElements = collect($columns)->sum(function ($col) {
        return count($col["children"] ?? []);
      });

      $gridTemplate = collect($columns)
        ->map(function ($c) {
          $w = $c["width"] ?? 1;
          return $w === "auto" ? "auto" : $w . "fr";
        })
        ->implode(" ");
    @endphp

    <{{ $cardUrl ? 'a' : 'div' }}
      {!! $cardUrl ? 'href="' . htmlspecialchars($cardUrl) . '"' : "" !!}
      class="block transform-gpu transition-all duration-500 ease-in-out h-full overflow-hidden {{ $bg }} {{ $borderWidth }} {{ $borderStyle }} {{ $borderColor }} {{ $radius }} {{ $hover }}"
    >
      <div class="{{ $padding }} h-full flex flex-col min-w-0">
        {{-- 🌟 PEMBUNGKUS BARIS (ROW) --}}
        <div
          class="grid {{ $alignY }} gap-4 lg:gap-5"
          style="grid-template-columns: {{ $gridTemplate }};"
        >
          @if ($totalElements === 0 && $isPreview)
            <div
              class="col-span-full flex w-full flex-col items-center justify-center rounded-xl border-2 border-dashed border-gray-300 bg-white/50 px-4 py-10 text-center opacity-80 mix-blend-luminosity"
            >
              <x-dynamic-component
                component="lucide-layout"
                class="mb-3 h-8 w-8 text-gray-400"
                stroke-width="1.5"
              />
              <span
                class="text-[11px] font-extrabold tracking-widest text-gray-400 uppercase"
                >Kartu Masih Kosong</span
              >
              <span class="mt-1 text-[10px] font-semibold text-gray-400"
                >Tambahkan elemen Teks atau Ikon melalui editor</span
              >
            </div>
          @endif

          @foreach ($columns as $col)
            @php
              // 🌟 KUNCI: Tarik properti align dari data kolom (default rata kiri/atas)
              $colAlign = $col["align"] ?? "items-start text-left";
            @endphp
            {{-- 🌟 PEMBUNGKUS KOLOM (COLUMN) --}}
            <div
              class="flex min-w-0 flex-col {{ $colAlign }} [&>*:last-child]:mb-0!"
            >
              @php
                // Rilis 129: elemen "Lipat / Selengkapnya" (collapse): elemen di BAWAH penanda pertama kolom terlipat di situs, satu tombol di bawahnya.
                // Kanvas / pratinjau editor: semuanya terbuka, penanda tampil sebagai pita. Tanpa elemen di bawah penanda = tidak ada yang dilipat.
                $foldSeen = false;
                $foldOpen = false;
                $foldMarker = null;
                $foldInEditor = ($canvasMode ?? false) || $isPreview;
                $foldHasTail =
                  count(\App\Content\Blocks\CardCollapse::split($col["children"] ?? [])[2]) > 0;
              @endphp
              @foreach ($col["children"] ?? [] as $el)
                @php
                  $type = $el["elementType"] ?? "text";
                  $style = $el["data"]["style"] ?? [];
                  $content = $el["data"]["content"] ?? [];
                @endphp

                {{-- 0. LIPAT / SELENGKAPNYA (penanda; elemen di bawahnya ikut terlipat) --}}
                @if ($type === "collapse")
                  @if (!$foldSeen)
                    @php
                      $foldSeen = true;
                      $foldMarker = $el;
                      $foldLabels = \App\Content\Blocks\CardCollapse::labels(
                        $el["data"]["content"] ?? [],
                        $lang,
                      );
                    @endphp
                    @if ($foldInEditor)
                      <div
                        class="my-2 flex w-full items-center gap-2 rounded-md border border-dashed border-amber-400 bg-amber-50 px-3 py-1.5 text-[11px] font-semibold text-amber-800"
                      >
                        <x-dynamic-component
                          component="lucide-chevrons-down-up"
                          class="h-3.5 w-3.5 shrink-0"
                          stroke-width="2.25"
                        />
                        Lipat: elemen di bawah garis ini terlipat di situs
                        (tombol &ldquo;{{ $foldLabels["more"] }}&rdquo;)
                      </div>
                    @elseif ($foldHasTail)
                      @php $foldOpen = true; @endphp
                      <div
                        x-data="{ open: {{ \App\Content\Blocks\CardCollapse::isOpen($el["data"]["style"] ?? []) ? "true" : "false" }} }"
                        class="flex w-full min-w-0 flex-col {{ $colAlign }}"
                      >
                        <div
                          id="fold-{{ preg_replace("/[^A-Za-z0-9_-]/", "", (string) ($el["id"] ?? "")) }}"
                          x-show="open"
                          x-collapse
                          x-cloak
                          class="flex w-full min-w-0 flex-col {{ $colAlign }} [&>*:last-child]:mb-0!"
                        >
                    @endif
                  @endif

                  {{-- 1. RENDER TEKS --}}
                @elseif ($type === "text")
                  @php
                    $text = $content[$lang] ?? ($content["id"] ?? "");
                    $isPill = $style["is_pill"] ?? false;
                    $margin = \App\Content\Blocks\ElementStyle::margin(
                      $style["margin"] ?? null,
                      true,
                    );
                    $color = $style["color"] ?? "text-ink-soft";
                  @endphp

                  @if (!empty(trim($text)))
                    @if ($isPill)
                      @php
                        $pillBg = $style["pill_bg"] ?? "bg-goldy-soft";
                        $pillRadius = $style["pill_radius"] ?? "rounded-md";
                      @endphp
                      <div
                        class="{{ trim($margin . " " . \App\Content\Blocks\ElementStyle::align($style["align"] ?? null)) }}"
                      >
                        <span
                          class="inline-block {{ $pillBg }} {{ $color }} {{ $pillRadius }} px-2.5 py-1 text-[11px] font-bold uppercase tracking-widest"
                        >
                          {{ $text }}
                        </span>
                      </div>
                    @else
                      @php
                        $font = $style["font"] ?? "font-sans";
                        // Rilis 69: ukuran (6), ketebalan, efek (miring/garis bawah/coret), dan huruf besar/kecil dari daftar putih
                        $look = \App\Content\Blocks\ElementStyle::textClasses($style);
                      @endphp
                      <div
                        class="{{ $font }} {{ $look }} {{ $color }} {{ $margin }}"
                      >
                        {{ $text }}
                      </div>
                    @endif
                  @endif

                  {{-- 2. RENDER IKON --}}
                @elseif ($type === "icon")
                  @php
                    $icon = $content["icon"] ?? "";
                    $iconBg = $style["bg"] ?? "bg-mist";
                    $iconColor = $style["color"] ?? "text-foresty";
                    $iconSize = $style["size"] ?? "w-10 h-10";
                    $iconRadius = $style["radius"] ?? "rounded-[14px]";
                    $iconMargin = \App\Content\Blocks\ElementStyle::margin(
                      $style["margin"] ?? null,
                    );
                  @endphp

                  @if ($icon)
                    <div
                      class="shrink-0 flex items-center justify-center {{ $iconBg }} {{ $iconColor }} {{ $iconSize }} {{ $iconRadius }} {{ $iconMargin }}"
                    >
                      <x-dynamic-component
                        :component="'lucide-' . $icon"
                        class="h-1/2 w-1/2"
                        stroke-width="2"
                      />
                    </div>
                  @endif

                  {{-- 3. RENDER FOTO PROFIL --}}
                  {{-- @elseif ($type === "profile_photo")
                  @php
                    // Teks Alt menggunakan multi-lang, URL tidak
                    $imgUrl = $content["url"] ?? "";
                    $imgAlt = $content["alt"][$lang] ?? ($content["alt"]["id"] ?? "");
                    // $imgSize = $style['size'] ?? 'w-20 h-20';
                    $imgSize = $style["size"] ?? "w-16 h-16 md:w-20 md:h-20";
                    $imgRadius = $style["radius"] ?? "rounded-full";
                    $imgBorder = $style["border"] ?? "border-0";
                    $imgBorderColor = $style["border_color"] ?? "border-transparent";
                  @endphp

                  @if ($imgUrl)
                    <div class="mb-3 shrink-0">
                      <img
                        src="{{ $imgUrl }}"
                        alt="{{ $imgAlt }}"
                        class="object-cover aspect-square shadow-sm {{ $imgSize }} {{ $imgRadius }} {{ $imgBorder }} {{ $imgBorderColor }}"
                      />
                    </div>
                  @endif --}}
                @elseif ($type === "profile_photo" || $type === "initials")
                  @php
                    // Konten
                    $imgUrl = $content["url"] ?? "";
                    // alt boleh teks biasa (panel saat ini) atau peta bahasa {id, en} (data lama)
                    $imgAlt = is_array($content["alt"] ?? null)
                      ? $content["alt"][$lang] ?? ($content["alt"]["id"] ?? "")
                      : (string) ($content["alt"] ?? "");
                    $initials = $content["text"] ?? "";

                    // Gaya Global (Berbagi antara Foto & Inisial)
                    $avatarSize = $style["size"] ?? "w-16 h-16 md:w-20 md:h-20"; // Bisa berisi font-size juga (misal: text-xl)
                    $avatarRadius = $style["radius"] ?? "rounded-full";
                    $avatarBorder = $style["border"] ?? "border-0";
                    $avatarBorderColor = $style["border_color"] ?? "border-transparent";

                    // Gaya Khusus Inisial
                    $avatarBgColor = $style["bg_color"] ?? "bg-emerald-700";
                    $avatarTextColor = $style["text_color"] ?? "text-white";
                    $avatarMargin = \App\Content\Blocks\ElementStyle::margin(
                      $style["margin"] ?? null,
                    );
                    // Rilis 130: kelas foto (rasio, isi bingkai, posisi fokus, latar bingkai, bentuk) disusun satu tempat; tanpa kunci baru = tampilan lama
                    $avatarPhoto = \App\Content\Blocks\ElementStyle::avatar($style)["img"];
                  @endphp

                  <div class="{{ $avatarMargin }} shrink-0">
                    @if ($type === "profile_photo" && $imgUrl)
                      {{-- A. Tampilan Foto Profil --}}
                      <img
                        src="{{ $imgUrl }}"
                        alt="{{ $imgAlt }}"
                        class="{{ $avatarPhoto }}"
                      />
                    @elseif ($type === "initials" || (!empty($initials) && !$imgUrl))
                      {{-- B. Tampilan Inisial Nama --}}
                      <div
                        class="flex aspect-square items-center justify-center font-bold uppercase tracking-wide shadow-sm {{ $avatarSize }} {{ $avatarRadius }} {{ $avatarBgColor }} {{ $avatarTextColor }} {{ $avatarBorder }} {{ $avatarBorderColor }}"
                      >
                        {{
                          $initials ?:
                            "AB"
                        }}
                      </div>
                    @endif
                  </div>

                  {{-- 3b. RENDER GAMBAR (rilis 69): di dalam ruang dalam kartu; tautan opsional --}}
                @elseif ($type === "image")
                  @php
                    $picUrl = $content["url"] ?? "";
                    $picAlt = is_array($content["alt"] ?? null)
                      ? $content["alt"][$lang] ?? ($content["alt"]["id"] ?? "")
                      : (string) ($content["alt"] ?? "");
                    // Aturan emas yang sama dengan tombol: kartu yang sudah berupa tautan tidak boleh memuat <a> lagi; di pratinjau editor tidak ada tautan
                    $picLink = $isPreview || $cardUrl ? "" : (string) ($content["link"] ?? "");
                    $pic = \App\Content\Blocks\ElementStyle::image($style);
                    // Keterangan (rilis 70b): peta bahasa {id, en}; bahasa kosong jatuh ke id. Tampilan = keterangan blok Gambar: tengah, kecil, miring, abu-abu
                    $picCap = is_array($content["caption"] ?? null)
                      ? trim(
                        (string) (($content["caption"][$lang] ?? "") !== ""
                          ? $content["caption"][$lang]
                          : $content["caption"]["id"] ?? ""),
                      )
                      : trim((string) ($content["caption"] ?? ""));
                  @endphp

                  @if ($picUrl)
                    <figure class="{{ $pic['margin'] }} w-full">
                      <div class="{{ $pic['wrap'] }}">
                        @if ($picLink)
                          <a href="{{ $picLink }}" class="block h-full w-full">
                            <img
                              src="{{ $picUrl }}"
                              alt="{{ $picAlt }}"
                              loading="lazy"
                              class="{{ $pic['img'] }}"
                            />
                          </a>
                        @else
                          <img
                            src="{{ $picUrl }}"
                            alt="{{ $picAlt }}"
                            loading="lazy"
                            class="{{ $pic['img'] }}"
                          />
                        @endif
                      </div>
                      @if ($picCap !== "")
                        <figcaption
                          class="mt-2 text-center text-sm leading-relaxed text-gray-500 italic"
                        >
                          {{ $picCap }}
                        </figcaption>
                      @endif
                    </figure>
                  @endif

                  {{-- 4. RENDER TOMBOL AKSI --}}
                @elseif ($type === "button")
                  @php
                    // Label menggunakan multi-lang, URL tidak
                    $btnLabel = $content["label"][$lang] ?? ($content["label"]["id"] ?? "");
                    $btnUrl = $content["url"] ?? "#";
                    $btnVariant = $style["variant"] ?? "solid";
                    $btnColor = $style["color"] ?? "foresty";
                    $btnRadius = $style["radius"] ?? "rounded-lg";
                    $btnAlign = $style["align"] ?? "self-start";
                    $btnMargin = \App\Content\Blocks\ElementStyle::margin($style["margin"] ?? null);

                    // Pemetaan Tema Warna
                    $btnClasses = match ($btnVariant . "-" . $btnColor) {
                      "solid-foresty" => "bg-foresty text-white hover:bg-emerald-800",
                      "solid-coral" => "bg-coral text-white hover:bg-orange-600",
                      "solid-dark" => "bg-gray-800 text-white hover:bg-gray-900",
                      "outline-foresty"
                        => "border-2 border-foresty text-foresty hover:bg-foresty hover:text-white",
                      "outline-coral"
                        => "border-2 border-coral text-coral hover:bg-coral hover:text-white",
                      "outline-dark"
                        => "border-2 border-gray-800 text-gray-800 hover:bg-gray-800 hover:text-white",
                      "ghost-foresty" => "text-foresty hover:bg-sage-soft",
                      "ghost-coral" => "text-coral hover:bg-orange-50",
                      "ghost-dark" => "text-gray-800 hover:bg-gray-200",
                      default => "bg-gray-200 text-gray-800 hover:bg-gray-300",
                    };

                    // Konversi self-start ke justify-start untuk pembungkus tombol
                    // $wrapperAlign = str_replace('self-', 'justify-', $btnAlign);
                    $wrapperAlign = str_replace("self-", "justify-", $btnAlign);
                    if (str_contains($colAlign, "items-center")) {
                      $wrapperAlign = "justify-center";
                    } elseif (str_contains($colAlign, "items-end")) {
                      $wrapperAlign = "justify-end";
                    }
                  @endphp

                  @if ($btnLabel)
                    <div
                      class="{{ $btnMargin }} flex w-full {{ $wrapperAlign }}"
                    >
                      {{-- Aturan Emas: Jika Kartu Induk punya URL, tombol ini JANGAN dirender sebagai tag <a> agar HTML tidak error --}}
                      <{{ $cardUrl ? 'span' : 'a' }}
                        {!! $cardUrl ? "" : 'href="' . htmlspecialchars($btnUrl) . '"' !!}
                        class="inline-block px-5 py-2 text-sm font-bold text-center transition-colors {{ $btnRadius }} {{ $btnClasses }} {{ $btnAlign === 'w-full' ? 'w-full' : '' }}"
                      >
                        {{ $btnLabel }}
                      </{{ $cardUrl ? 'span' : 'a' }}>
                    </div>
                  @endif

                  {{-- 4b. RENDER TOMBOL BUILDER (rilis 102): tombol tautan atau "Salin teks"; renderer blok Tombol yang sama --}}
                @elseif ($type === "button-builder")
                  <div
                    class="w-full {{ \App\Content\Blocks\ElementStyle::margin($style["margin"] ?? null) }}"
                  >
                    <x-blocks.render.button-builder
                      :data="$el['data'] ?? []"
                      :lang="$lang"
                      :in-link="$cardUrl !== ''"
                    />
                  </div>

                  {{-- 4c. RENDER GARIS PEMISAH (rilis 124): garis di antara elemen lain; semua kelas dari daftar putih ElementStyle::divider() --}}
                @elseif ($type === "divider")
                  <div
                    role="separator"
                    class="{{ \App\Content\Blocks\ElementStyle::divider($style) }}"
                  ></div>

                  {{-- 5. RENDER AKORDION / FAQ --}}
                @elseif ($type === "accordion")
                  @php
                    // Teks Pertanyaan & Jawaban menggunakan multi-lang
                    $question = $content["question"][$lang] ?? ($content["question"]["id"] ?? "");
                    $answer = $content["answer"][$lang] ?? ($content["answer"]["id"] ?? "");
                    $theme = $style["theme"] ?? "foresty";
                    $accMargin = \App\Content\Blocks\ElementStyle::margin($style["margin"] ?? null);

                    $activeText = match ($theme) {
                      "coral" => "text-coral",
                      "dark" => "text-gray-900",
                      default => "text-foresty",
                    };
                    $activeBg = match ($theme) {
                      "coral" => "bg-orange-50",
                      "dark" => "bg-gray-200",
                      default => "bg-sage-soft",
                    };
                    $hoverBorder = match ($theme) {
                      "coral" => "hover:border-coral/50",
                      "dark" => "hover:border-gray-500",
                      default => "hover:border-foresty/50",
                    };
                  @endphp

                  @if (!empty($question) || !empty($answer))
                    <div
                      x-data="{ open: false }"
                      class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm transition-colors duration-300 {{ $hoverBorder }} w-full {{ $accMargin }}"
                      {{-- Mencegah klik akordion mengaktifkan link kartu induk (jika ada) --}}
                      x-on:click.prevent
                    >
                      <button
                        type="button"
                        x-on:click="open = !open"
                        class="flex w-full cursor-pointer items-center justify-between gap-4 px-5 py-4 text-left outline-none"
                      >
                        <span
                          class="text-[15px] font-semibold transition-colors"
                          x-bind:class="open ? '{{ $activeText }}' : 'text-gray-800'"
                        >
                          {{ $question }}
                        </span>

                        <div
                          class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-gray-50 transition-transform duration-300"
                          x-bind:class="open ? 'rotate-180 {{ $activeBg }} {{ $activeText }}' : 'text-gray-400'"
                        >
                          <x-dynamic-component
                            component="lucide-chevron-down"
                            class="h-4 w-4"
                            stroke-width="2.5"
                          />
                        </div>
                      </button>

                      <div x-show="open" x-collapse x-cloak>
                        <div
                          class="border-t border-gray-100 px-5 pt-3 pb-5 text-sm leading-relaxed text-gray-600"
                        >
                          {!!
                            nl2br(
                              e($answer),
                            )
                          !!}
                        </div>
                      </div>
                    </div>
                  @endif
                @endif

              @endforeach
              @if ($foldOpen)
              {{-- tutup kelompok terlipat, lalu tombol di bawahnya (Rilis 129) --}}
              @php
                $foldStyle = $foldMarker["data"]["style"] ?? [];
                $foldMargin = \App\Content\Blocks\ElementStyle::margin(
                  $foldStyle["margin"] ?? null,
                );
                $foldId = preg_replace(
                  "/[^A-Za-z0-9_-]/",
                  "",
                  (string) ($foldMarker["id"] ?? ""),
                );
              @endphp
            </div>
            <div
              class="flex w-full {{ \App\Content\Blocks\CardCollapse::alignClass($foldStyle) }} {{ $foldMargin }}"
            >
              <button
                type="button"
                x-on:click.prevent="open = !open"
                x-bind:aria-expanded="open.toString()"
                aria-controls="fold-{{ $foldId }}"
                class="inline-flex cursor-pointer items-center outline-none {{ \App\Content\Blocks\CardCollapse::lookClass($foldStyle) }}"
              >
                <span x-show="!open">{{
                  $foldLabels[
                    "more"
                  ]
                }}</span>
                <span x-show="open" x-cloak>{{
                  $foldLabels[
                    "less"
                  ]
                }}</span>
                <span
                  class="inline-flex transition-transform duration-300"
                  x-bind:class="open ? 'rotate-180' : ''"
                >
                  <x-dynamic-component
                    component="lucide-chevron-down"
                    class="h-4 w-4"
                    stroke-width="2.5"
                  />
                </span>
              </button>
            </div>
            </div>
            @endif
            </div>
          @endforeach
        </div>
      </div>
    </{{ $cardUrl ? 'a' : 'div' }}>
  @endforeach
</div>
