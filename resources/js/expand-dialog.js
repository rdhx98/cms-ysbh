/**
 * Rilis 138: jendela "Perluas" untuk editor yang terlalu sempit di panel kanan (Tiptap dan kisi tabel).
 *
 * Jendela ini TIDAK membuat editor baru. Pemanggil memindahkan elemen editor yang sudah ada ke wadah jendela (mount) dan mengembalikannya ke
 * tempat semula saat jendela ditutup (unmount). Isi, kursor, seleksi, dan riwayat batalnya utuh karena yang berpindah hanya letak elemennya,
 * dan jalur tulis ke data tidak berubah sama sekali. Berkas ini murni DOM (tanpa Alpine/Livewire) supaya bisa diuji sendiri.
 *
 *   openExpandDialog({
 *     title,                 judul jendela (teks)
 *     mount(container),      pindahkan editor ke `container` (elemen DOM jendela); dipanggil sekali saat dibuka
 *     unmount(),             kembalikan semuanya; dipanggil sekali saat ditutup
 *     extra(container),      opsional: kembalikan Node tambahan untuk header (mis. kontrol bahasa Ganda | EN | ID dari langSwitch())
 *     canClose(),            opsional: false = Esc diabaikan (mis. dialog tautan sedang terbuka di atasnya)
 *     returnFocus,           opsional: elemen yang difokuskan lagi setelah ditutup
 *     opened(),              opsional: dipanggil setelah wadah terpasang (mis. memfokuskan editor)
 *   }) -> { close(), body, isOpen() }  (null bila sudah ada satu jendela terbuka)
 *
 * Penutupan: tombol Selesai, Esc, atau klik di latar redup. Tab berputar di dalam jendela. Lapisan z 90, di bawah dialog tautan Tiptap (z 100).
 */
let current = null

const el = (tag, attrs = {}, style = '') => {
  const n = document.createElement(tag)
  for (const [k, v] of Object.entries(attrs)) n.setAttribute(k, v)
  if (style) n.setAttribute('style', style)
  return n
}

const FOCUSABLE = 'a[href],button:not([disabled]),input:not([disabled]),select:not([disabled]),textarea:not([disabled]),[contenteditable="true"],[tabindex]:not([tabindex="-1"])'

export function openExpandDialog(opts = {}) {
  if (current) return null
  const { title = '', mount, unmount, extra, canClose, returnFocus, opened } = opts

  const veil = el('div', { 'data-expand-veil': '' }, 'position:fixed;inset:0;z-index:90;display:flex;align-items:center;justify-content:center;padding:16px;background:rgba(0,0,0,.45)')
  const dlg = el(
    'div',
    { role: 'dialog', 'aria-modal': 'true', 'aria-labelledby': 'expand-dialog-title', 'data-expand-dialog': '' },
    'display:flex;flex-direction:column;width:min(1040px,100%);max-height:100%;background:#fff;border-radius:12px;box-shadow:0 25px 50px -12px rgba(0,0,0,.35);overflow:hidden',
  )
  const head = el('div', {}, 'display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;padding:10px 16px;border-bottom:1px solid #e5e7eb')
  const ttl = el('span', { id: 'expand-dialog-title' }, 'font-weight:700;font-size:13px;color:#1f2937')
  ttl.textContent = title
  const right = el('div', {}, 'display:flex;align-items:center;gap:14px;margin-left:auto')
  const done = el('button', { type: 'button', 'data-expand-done': '' }, 'border:1px solid #d1d5db;border-radius:8px;background:#fff;padding:5px 14px;font-size:13px;font-weight:700;color:#374151;cursor:pointer')
  done.textContent = 'Selesai'
  const body = el('div', { 'data-expand-body': '' }, 'padding:16px;overflow:auto;min-height:0;flex:1 1 auto')

  head.append(ttl, right)
  right.append(done)
  dlg.append(head, body)
  veil.append(dlg)
  document.body.appendChild(veil)

  let open = true
  const close = () => {
    if (!open) return
    open = false
    try {
      if (typeof unmount === 'function') unmount()
    } finally {
      window.removeEventListener('keydown', onKey, true)
      veil.remove()
      current = null
      if (returnFocus && typeof returnFocus.focus === 'function') returnFocus.focus()
    }
  }
  const onKey = (e) => {
    if (e.key === 'Escape') {
      if (typeof canClose === 'function' && !canClose()) return // ada dialog lain di atasnya: biarkan ia yang menangani Esc
      e.preventDefault()
      e.stopPropagation()
      close()
      return
    }
    if (e.key === 'Tab') {
      const items = [...dlg.querySelectorAll(FOCUSABLE)].filter((n) => n.offsetParent !== null || n === document.activeElement)
      if (!items.length) return
      const first = items[0]
      const last = items[items.length - 1]
      const active = document.activeElement
      if (!dlg.contains(active)) {
        e.preventDefault()
        first.focus()
      } else if (e.shiftKey && active === first) {
        e.preventDefault()
        last.focus()
      } else if (!e.shiftKey && active === last) {
        e.preventDefault()
        first.focus()
      }
    }
  }
  window.addEventListener('keydown', onKey, true)
  done.addEventListener('click', close)
  veil.addEventListener('mousedown', (e) => {
    if (e.target === veil) close()
  })

  current = { close, body, isOpen: () => open }
  try {
    if (typeof extra === 'function') {
      const n = extra(body)
      if (n) right.insertBefore(n, done)
    }
    if (typeof mount === 'function') mount(body)
  } catch (err) {
    close()
    throw err
  }
  if (typeof opened === 'function') opened()
  else done.focus()
  return current
}

/**
 * Rilis 140: kontrol bahasa "Ganda | EN | ID" untuk header jendela (rupa yang sama dengan <x-content.lang-switch> di editor: pil abu-abu, segmen aktif putih).
 * Murni DOM. options = [{value, label}], value = pilihan awal; onChange(value) dipanggil saat berganti. Mengembalikan elemen (group dengan
 * data-expand-lang) yang punya set(value) untuk mengubah pilihan dari luar.
 */
export function langSwitch(options, value, onChange) {
  const group = el('div', { role: 'group', 'aria-label': 'Bahasa yang ditampilkan', 'data-expand-lang': '' }, 'display:inline-flex;align-items:center;border-radius:12px;background:#f3f4f6;padding:4px')
  const buttons = new Map()
  let current = value
  const paint = () => {
    for (const [v, b] of buttons) {
      const on = v === current
      b.setAttribute('aria-pressed', on ? 'true' : 'false')
      b.style.background = on ? '#fff' : 'transparent'
      b.style.color = on ? '#064f3b' : '#6b7280'
      b.style.boxShadow = on ? '0 1px 2px rgba(0,0,0,.08)' : 'none'
    }
  }
  for (const o of options) {
    const b = el('button', { type: 'button', 'data-expand-lang-option': String(o.value) }, 'border:0;border-radius:8px;padding:5px 12px;font-size:13px;font-weight:600;cursor:pointer;line-height:1.2')
    b.textContent = o.label
    b.addEventListener('click', () => {
      if (current === o.value) return
      current = o.value
      paint()
      if (typeof onChange === 'function') onChange(current)
    })
    buttons.set(o.value, b)
    group.appendChild(b)
  }
  group.set = (v) => {
    if (!buttons.has(v)) return
    current = v
    paint()
  }
  paint()
  return group
}

/** Untuk uji: ada jendela terbuka? */
export function expandDialogOpen() {
  return current !== null
}
