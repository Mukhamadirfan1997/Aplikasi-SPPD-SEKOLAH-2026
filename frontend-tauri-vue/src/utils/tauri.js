/**
 * Pembantu kecil untuk mendeteksi dan memanggil API Tauri v2.
 * Semua panggilan dibungkus agar browser LAN tetap berjalan normal.
 */
export function adalahTauri() {
  return typeof window !== 'undefined' && Boolean(window.__TAURI_INTERNALS__ || window.isTauri)
}

/** Panggil perintah Rust dari frontend; null bila bukan aplikasi Tauri. */
export async function panggilTauri(nama, argumen = {}) {
  if (!adalahTauri())
    return null

  const { invoke } = await import('@tauri-apps/api/core')
  return invoke(nama, argumen)
}

/** Dialog simpan/buka bawaan Tauri; null bila bukan Tauri. */
export async function dialogTauri() {
  if (!adalahTauri())
    return null

  return import('@tauri-apps/plugin-dialog')
}

/**
 * Buka pratinjau cetak. Di dalam Tauri, pratinjau tampil pada jendela aplikasi
 * sendiri agar dialog cetak WebView2 bisa dipakai. Bila pembuatan jendela
 * gagal, URL dicoba dibuka di browser bawaan sebagai cadangan.
 */
export async function bukaUrl(url) {
  if (!url)
    return

  if (adalahTauri()) {
    try {
      await panggilTauri('buka_pratinjau', { url })
      return
    }
    catch (galat) {
      console.warn('Jendela pratinjau gagal dibuka, memakai browser:', galat)
      await panggilTauri('buka_di_browser', { url })
      return
    }
  }

  window.open(url, '_blank', 'noopener')
}
