{{-- step-renderer: 141 --}}
{{--
  Rilis 141: font dan ukuran ANGKA (num_font/num_size) dan LABEL (label_font/label_size) terpisah; titik vertikal ikut sejajar baris pertama label bila ukuran label diubah.
  Penanda versi di baris pertama berkas ini dibaca panel Grup Langkah (App\Editor\StepRendererCheck): jangan dihapus. Berkas yang tidak memuatnya dianggap renderer lama.
  Grup Langkah (rilis 66, diperbarui rilis 73 dan 74): versi baru renderer milik proyek Anda. Perubahan dari berkas Anda: warna angka, bentuk latar angka dan warna garis
  (kelas dari StepStyle); tata letak, orientasi, dan isi anak TIDAK diubah.
  Rilis 73: di kanvas editor ($canvasMode) isi tiap langkah (kartu) membawa data-block-id / data-block-type, sehingga bisa difokus dari outline,
  panel kanan, atau klik di kanvas (sama seperti blok di dalam Kolom). Penandanya hanya ada di kanvas: keluaran landing tidak berubah. Di kanvas animasi reveal dimatikan.
  Rilis 77: Orientasi Vertikal/Horizontal + Poros (Kiri/Tengah; Atas/Bawah/Tengah) dibaca lewat StepStyle::resolve ($style['layout']); "Balik urutan" membalik daftar langkah
  saat tampil (array_reverse), jadi nomor, animasi, selang-seling dan label mengikuti urutan tampil. Titik bentuk Tumpul memakai sudut kecil (rounded-xs / rounded-sm / rounded-md).
  Rilis 75 (horizontal): satu grid tiga baris (atas, poros, bawah) dengan SATU garis poros menerus; Lebar Poros Tetap (memenuhi kontainer, sebaran kiri/tengah/antar,
  di HP menumpuk vertikal) atau Geser (selebar isi, bisa digeser ke samping, juga di HP); poros tengah = kartu selang-seling atas/bawah; titik + label; maksimal 12 langkah.
  Kelas penempatan ditulis utuh (md:col-start-1 .. md:col-start-12, pl-8 md:pl-0, md:col-end-1 .. md:col-end-12, md:row-start-1 .. md:row-start-3 dan versi tanpa md:).
  Rilis 74 (vertikal): penanda Angka atau Titik + label (label dua bahasa per langkah, data.labels), poros Samping atau Tengah (kartu selang-seling di md ke atas;
  di HP selalu poros samping dengan label di atas kartu). Tanpa kunci baru tampilannya sama persis dengan rilis 73.
  Kelas baru yang harus terbaca pemindai Tailwind: md:grid md:grid-cols-[1fr_auto_1fr] md:col-start-1 md:col-start-2 md:col-start-3 md:row-start-1 md:text-left md:text-right md:hidden hidden md:block w-28 mb-2 text-[10px] leading-tight text-center
  Kelas yang harus terbaca pemindai Tailwind dan dibentuk di StepStyle: rounded-none rounded-full rounded-xl opacity-30 opacity-60 opacity-100 shadow-sm text-white bg-white
--}}
@props (["block", "data", "lang", "allContent"])

@php
  // 1. Konfigurasi Gaya dari Editor
  // Rilis 66: bentuk dan warna angka + garis dari palet (App\Content\Blocks\StepStyle). Data lama ("bg-foresty text-white", "bg-foresty/30") dibaca juga.
  // Rilis 141: daftar font yang boleh = config('cms.fonts') bila ada (selain itu cukup pola font-nama)
  $cfgFonts = array_keys((array) config("cms.fonts", []));
  $style = \App\Content\Blocks\StepStyle::resolve(
    $data,
    $cfgFonts === [] ? null : $cfgFonts,
  );
  // Rilis 77: orientasi Vertikal/Horizontal + poros (Kiri/Tengah; Atas/Bawah/Tengah). StepStyle menerjemahkannya, dan data lama (horizontal-top/-bottom), ke:
  $orientation = $style["layout"]; // vertical, horizontal-top, horizontal-bottom (poros Tengah dibaca dari $center)
  $nodeClass = $style["badge"];
  $lineClass = $style["line"];
  $gapClass = $data["gap"] ?? "gap-8";

  // Ambil ID anak-anak (kartu/konten di dalam grup langkah ini)
  $childIds = $data["children"] ?? [];
  // Rilis 77: "Balik urutan" membalik tampilan (vertikal: bawah ke atas; horizontal: kanan ke kiri) tanpa mengurutkan ulang blok.
  // Nomor, jeda animasi, selang-seling kartu, dan label mengikuti urutan tampil.
  if ($style["reverse"]) {
    $childIds = array_reverse(array_values($childIds));
  }
  $totalItems = count($childIds);
  $inCanvas = (bool) ($canvasMode ?? false);

  // Rilis 74-75: titik + label dan poros tengah (vertikal dan horizontal)
  $dotMode = $style["marker"] === "dot";
  $center = $style["axis"] === "center";
  $startRight = $style["start"] === "right";
  $labels = [];
  foreach ($childIds as $lid) {
    $labels[$lid] = is_string($lid)
      ? \App\Content\Blocks\StepStyle::label($data, $lid, (string) $lang)
      : "";
  }
  $anyLabel = count(array_filter($labels, fn($t) => $t !== "")) > 0;
@endphp

<div id="{{ $block['anchor'] ?? '' }}" class="my-8 w-full">
  {{-- ======================================================== --}}
  {{-- TATA LETAK VERTIKAL (Seperti pada gambar referensi) --}}
  {{-- ======================================================== --}}
  @if ($orientation === "vertical")
    <div class="flex flex-col">
      @foreach ($childIds as $index => $childId)
        @if (isset($allContent[$childId]))
          @php
            $childBlock = $allContent[$childId];
            $component =
              "blocks.render." . str_replace("_", "-", $childBlock["type"] ?? "unknown");
            $delay = $index * 150; // Efek muncul satu per satu
            $childType = str_replace("_", "-", $childBlock["type"] ?? "unknown");
            $label = $labels[$childId] ?? "";
            $cardRight = ($index % 2 === 0) === $startRight; // poros tengah: kartu langkah ini di kanan?
            $nodeCls = trim(
              $nodeClass .
                " " .
                (mb_strlen($label) > 2
                  ? ($style["num_sized"]
                    ? "leading-tight text-center"
                    : "text-[10px] leading-tight text-center")
                  : ""),
            );
          @endphp

          <div
            class="{{ trim('flex ' . $gapClass . ' group ' . ($inCanvas ? '' : 'reveal animate-scroll-reveal') . ' ' . ($center ? 'md:grid md:grid-cols-[1fr_auto_1fr]' : '')) }}"
            @unless ($inCanvas) style="transition-delay: {{ $delay }}ms;" @endunless
          >
            {{-- Poros samping + titik: label di kolom kiri (md ke atas); di HP label ada di atas kartu --}}
            @if ($dotMode && !$center && $anyLabel)
              <div
                class="hidden md:block w-28 shrink-0 text-right {{ $style['label'] }}"
              >
                {{ $label }}
              </div>
            @endif

            <!-- Kolom Indikator (Angka/Titik & Garis) -->
            <div
              class="{{ trim('flex flex-col items-center ' . ($center ? 'md:col-start-2 md:row-start-1' : '')) }}"
            >
              @if ($dotMode)
                @if ($style["dot"] !== "")
                  <div
                    class="relative z-10 shrink-0 {{ $style['dot'] }}"
                    @if ($style["dot_style"] !== "") style="{{ $style['dot_style'] }}" @endif
                  ></div>
                @endif
              @else
                <!-- Lingkaran Angka (atau label manual) -->
                <div
                  class="relative z-10 flex h-10 w-10 shrink-0 items-center justify-center font-bold transition-transform duration-300 group-hover:scale-110 {{ $nodeCls }}"
                >
                  {{
                    $label !== ""
                      ? $label
                      : $index + 1
                  }}
                </div>
              @endif

              <!-- Potongan Garis Vertikal (Tidak dirender di elemen terakhir) -->
              @if (!$loop->last)
                <div
                  class="w-0.5 flex-1 my-2 rounded-full {{ $lineClass }}"
                ></div>
              @endif
            </div>

            <!-- Kolom Konten -->
            <div
              class="{{ trim('flex-1 pb-10 ' . ($center ? ($cardRight ? 'md:col-start-3 md:row-start-1' : 'md:col-start-1 md:row-start-1') : '')) }}"
            >
              @if ($dotMode && $label !== "")
                <div class="md:hidden mb-2 {{ $style['label'] }}">
                  {{ $label }}
                </div>
              @endif
              @if ($inCanvas)
                <div
                  data-block-id="{{ $childId }}"
                  data-block-type="{{ $childType }}"
                >
              @endif
              <x-dynamic-component
                :component="$component"
                :data="$childBlock['data'] ?? []"
                :lang="$lang"
                :all-content="$allContent"
              />
              @if ($inCanvas)
            </div>

        @endif
        </div>

        {{-- Poros tengah + titik: label di sisi seberang kartu (md ke atas) --}}
        @if ($dotMode && $center)
          <div
            class="{{ 'hidden md:block md:row-start-1 ' . ($cardRight ? 'md:col-start-1 md:text-right' : 'md:col-start-3 md:text-left') . ' ' . $style['label'] }}"
          >
            {{ $label }}
          </div>
        @endif

        </div>

  @endif
  @endforeach
</div>

{{-- ======================================================== --}}
{{-- TATA LETAK HORIZONTAL (rilis 75): grid 3 baris (atas, poros, bawah), satu garis poros --}}
{{-- ======================================================== --}}
@else
@php
  $steps = [];
  foreach ($childIds as $cid) {
    if (isset($allContent[$cid])) {
      $steps[] = $cid;
    }
  }
  $steps = array_slice($steps, 0, \App\Content\Blocks\StepStyle::HORIZONTAL_MAX);
  $n = count($steps);
  $overflow = $style["fit"] === "overflow";
  $colStart = $overflow
    ? [
      1 => "col-start-1",
      "col-start-2",
      "col-start-3",
      "col-start-4",
      "col-start-5",
      "col-start-6",
      "col-start-7",
      "col-start-8",
      "col-start-9",
      "col-start-10",
      "col-start-11",
      "col-start-12",
    ]
    : [
      1 => "md:col-start-1",
      "md:col-start-2",
      "md:col-start-3",
      "md:col-start-4",
      "md:col-start-5",
      "md:col-start-6",
      "md:col-start-7",
      "md:col-start-8",
      "md:col-start-9",
      "md:col-start-10",
      "md:col-start-11",
      "md:col-start-12",
    ];
  $colEnd = $overflow
    ? [
      1 => "col-end-1",
      "col-end-2",
      "col-end-3",
      "col-end-4",
      "col-end-5",
      "col-end-6",
      "col-end-7",
      "col-end-8",
      "col-end-9",
      "col-end-10",
      "col-end-11",
      "col-end-12",
    ]
    : [
      1 => "md:col-end-1",
      "md:col-end-2",
      "md:col-end-3",
      "md:col-end-4",
      "md:col-end-5",
      "md:col-end-6",
      "md:col-end-7",
      "md:col-end-8",
      "md:col-end-9",
      "md:col-end-10",
      "md:col-end-11",
      "md:col-end-12",
    ];
  $rowStart = $overflow
    ? [1 => "row-start-1", "row-start-2", "row-start-3"]
    : [1 => "md:row-start-1", "md:row-start-2", "md:row-start-3"];
  // "antar" dibuat lewat lebar kolom (lihat $between), bukan justify-between, agar jarak antar kolom tetap dan garis poros bisa dihitung
  $justifyCls = [
    "start" => "md:justify-start",
    "center" => "md:justify-center",
    "between" => "md:justify-start",
  ][$style["justify"]];
  $gapPx =
    ["gap-4" => 16, "gap-8" => 32, "gap-12" => 48, "gap-16" => 64][$gapClass] ??
    32;
  $trackW = (int) $style["width"];
  $minW = \App\Content\Blocks\StepStyle::WIDTH_MIN;
  // Sebaran "antar": kolom 1..n-1 sama lebar dan mengisi sisa ruang (1fr), kolom terakhir selebar langkah; jarak antar kolom tetap sama dengan Jarak,
  // sehingga garis poros bisa berakhir tepat di penanda terakhir. Kartu dibatasi selebar langkah (max-width).
  $between = !$overflow && $style["justify"] === "between" && $n > 1;
  if ($overflow) {
    $cols = "repeat(" . $n . ", " . $trackW . "px)";
  } elseif ($between) {
    $cols =
      "repeat(" .
      ($n - 1) .
      ", minmax(" .
      $minW .
      "px, 1fr)) minmax(" .
      $minW .
      "px, " .
      $trackW .
      "px)";
  } else {
    $cols = "repeat(" . $n . ", minmax(" . $minW . "px, " . $trackW . "px))";
  }
  $capStyle = $between ? "max-width: " . $trackW . "px;" : "";
  // garis penghubung mobile (mode Tetap menumpuk vertikal): di bawah penanda, rata dengan tengahnya
  $mLine = $dotMode
    ? ["s" => "left-1.5 top-3", "m" => "left-2 top-4", "l" => "left-2.5 top-5"][
        $data["dot_size"] ?? "m"
      ] ?? "left-2 top-4"
    : "left-5 top-10";
@endphp

<div
  class="{{ $overflow ? 'overflow-x-auto snap-x snap-proximity pb-3' : 'md:overflow-x-auto' }}"
  style="scrollbar-width: thin"
>
  <div
    class="{{ $overflow ? 'grid w-max gap-y-0 [grid-template-columns:var(--cols)]' : 'grid grid-cols-1 gap-y-8 md:gap-y-0 md:[grid-template-columns:var(--cols)] ' . $justifyCls }}"
    style="--cols: {{ $cols }}; column-gap: {{ $gapPx }}px;"
  >
    {{-- Satu garis poros dari tengah penanda pertama sampai tengah penanda terakhir --}}
    @if ($n > 1)
      <div
        class="{{ ($overflow ? '' : 'hidden md:block ') . $rowStart[2] . ' ' . $colStart[1] . ' ' . $colEnd[$n] . ' self-center h-0.5 rounded-full ' . $lineClass }}"
        style="margin-left: {{ (int) $style['half'] }}px; margin-right: -{{ (int) $style['half'] + $gapPx }}px;"
      ></div>
    @endif

    @foreach ($steps as $p => $childId)
      @php
        $childBlock = $allContent[$childId];
        $component =
          "blocks.render." . str_replace("_", "-", $childBlock["type"] ?? "unknown");
        $childType = str_replace("_", "-", $childBlock["type"] ?? "unknown");
        $delay = $p * 150;
        $label = $labels[$childId] ?? "";
        $nodeCls = trim(
          $nodeClass .
            " " .
            (mb_strlen($label) > 2
              ? ($style["num_sized"]
                ? "leading-tight text-center"
                : "text-[10px] leading-tight text-center")
              : ""),
        );
        // kartu di atas poros? Samping: "Horiz. Bawah" = kartu di atas; Tengah: selang-seling mulai dari sisi pilihan
        $cardAbove = $center
          ? ($p % 2 === 0) === ($style["edge"] === "top")
          : $orientation === "horizontal-bottom";
        $cardRow = $cardAbove ? 1 : 3;
        $labelRow = $cardAbove ? 3 : 1;
        // HP (mode Tetap): kartu digeser ke kanan (pl-8) agar garis penghubung lewat di sisi kiri, tidak menembus kartu
        $cardPad = $overflow
          ? ($cardAbove
            ? "pb-4"
            : "pt-4")
          : ($cardAbove
            ? "pt-3 pl-8 md:pb-4 md:pl-0"
            : "pt-3 pl-8 md:pt-4 md:pl-0");
        $labelPad = $cardAbove ? "pt-3" : "pb-3";
      @endphp

      <div
        class="{{ $overflow ? 'contents' : 'relative flex flex-col md:contents' }}"
      >
        <!-- Sel poros: angka atau titik (label ikut di baris yang sama pada HP, mode Tetap) -->
        <div
          class="{{ $rowStart[2] . ' ' . $colStart[$p + 1] . ' relative z-10 flex items-center snap-start' }}"
        >
          @if ($dotMode)
            @if ($style["dot"] !== "")
              <div
                class="shrink-0 {{ $style['dot'] }}"
                style="margin-top: 0"
              ></div>
            @endif
            @if (!$overflow && $label !== "")
              <div class="md:hidden ml-3 {{ $style['label'] }}">
                {{ $label }}
              </div>
            @endif
          @else
            <div
              class="relative z-10 flex h-10 w-10 shrink-0 items-center justify-center font-bold transition-transform duration-300 hover:scale-110 {{ $nodeCls }}"
            >
              {{
                $label !== ""
                  ? $label
                  : $p + 1
              }}
            </div>
          @endif
        </div>

        {{-- Sel label (titik + label), di sisi poros yang berlawanan dengan kartu --}}
        @if ($dotMode && $label !== "")
          <div
            class="{{ ($overflow ? '' : 'hidden md:block ') . $rowStart[$labelRow] . ' ' . $colStart[$p + 1] . ' ' . $labelPad . ' ' . $style['label'] }}"
          >
            {{ $label }}
          </div>
        @endif

        <!-- Sel kartu -->
        <div
          class="{{ trim($rowStart[$cardRow] . ' ' . $colStart[$p + 1] . ' min-w-0 ' . $cardPad . ' ' . ($inCanvas ? '' : 'reveal animate-scroll-reveal')) }}"
          style="{{ trim($capStyle . ($inCanvas ? '' : ' transition-delay: ' . $delay . 'ms;')) }}"
        >
          @if ($inCanvas)
            <div
              data-block-id="{{ $childId }}"
              data-block-type="{{ $childType }}"
            >
          @endif
          <x-dynamic-component
            :component="$component"
            :data="$childBlock['data'] ?? []"
            :lang="$lang"
            :all-content="$allContent"
          />
          @if ($inCanvas)
        </div>
        @endif
      </div>

      {{-- Garis penghubung HP (mode Tetap menumpuk vertikal) --}}
      @if (!$overflow && !$loop->last)
        <div
          class="md:hidden absolute w-0.5 -translate-x-1/2 -bottom-8 {{ $mLine }} {{ $lineClass }}"
        ></div>
      @endif
      </div>
    @endforeach
  </div>
</div>
@endif

</div>
