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
