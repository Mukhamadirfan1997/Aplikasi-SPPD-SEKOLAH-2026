/**
 * Alur pembaruan aplikasi desktop lewat GitHub Releases.
 *
 * Semua panggilan plugin hanya dijalankan di dalam Tauri. Di browser (akses
 * LAN) tombol pembaruan tidak dipakai karena pembaruan dipasang pada komputer
 * utama, bukan pada perangkat yang membuka lewat browser.
 */
import http from '@/services/api'
import { adalahTauri, panggilTauri } from './tauri'

const VERSI_PENGEMBANGAN = '1.1.0'

/** Versi aplikasi yang sedang dipakai (diambil dari runtime Tauri bila ada). */
export async function versiTerpasang() {
  if (!adalahTauri())
    return VERSI_PENGEMBANGAN

  try {
    const { getVersion } = await import('@tauri-apps/api/app')

    return await getVersion()
  }
  catch {
    return VERSI_PENGEMBANGAN
  }
}

/**
 * Cek rilis terbaru. Tidak ada pembaruan dibalas dengan `tersedia: false`.
 * Objek `pembaruan` dikembalikan apa adanya untuk dipakai saat instalasi.
 */
export async function periksaPembaruan() {
  if (!adalahTauri()) {
    return {
      tersedia: false,
      pesan: 'Pembaruan otomatis hanya tersedia pada aplikasi desktop.',
    }
  }

  try {
    const { check } = await import('@tauri-apps/plugin-updater')
    const pembaruan = await check()

    if (!pembaruan) {
      return {
        tersedia: false,
        pesan: 'Aplikasi sudah memakai versi terbaru.',
      }
    }

    return {
      tersedia: true,
      pembaruan,
      versi: pembaruan.version,
      catatan: pembaruan.body || '',
      tanggal: pembaruan.date || '',
    }
  }
  catch (galat) {
    return {
      tersedia: false,
      pesan: 'Pembaruan tidak dapat diperiksa. Pastikan komputer terhubung internet, lalu coba lagi.',
      rincian: galat?.message || String(galat),
    }
  }
}

/**
 * Cadangkan data dulu, lalu unduh dan pasang pembaruan. Di Windows aplikasi
 * ditutup otomatis oleh installer sebelum pemasangan, jadi cadangan harus
 * selesai lebih dulu. Sidecar dihentikan setelah unduhan, tepat sebelum
 * pemasangan, agar DLL PHP tidak terkunci saat NSIS menimpa berkas.
 */
export async function pasangPembaruan(pembaruan, padaProgres = () => {}) {
  padaProgres({ tahap: 'cadangan', persentase: 0, pesan: 'Membuat cadangan data...' })

  try {
    const respon = await http.post('/backup', { simpan: true })
    const nama = respon.data?.data?.nama || 'cadangan otomatis'

    padaProgres({ tahap: 'cadangan', persentase: 0, pesan: `Cadangan dibuat: ${nama}` })
  }
  catch (galat) {
    throw new Error(
      `Cadangan gagal dibuat, pembaruan dibatalkan agar data tetap aman. ${galat.pesan || ''}`.trim(),
    )
  }

  let total = 0
  let diunduh = 0

  try {
    await pembaruan.download(peristiwa => {
      if (peristiwa.event === 'Started') {
        total = peristiwa.data.contentLength || 0
        padaProgres({ tahap: 'unduh', persentase: 0, pesan: 'Mengunduh pembaruan...' })
      }
      else if (peristiwa.event === 'Progress') {
        diunduh += peristiwa.data.chunkLength || 0

        const persentase = total > 0 ? Math.min(100, Math.round((diunduh / total) * 100)) : 0

        padaProgres({ tahap: 'unduh', persentase, pesan: `Mengunduh pembaruan ${persentase}%` })
      }
      else if (peristiwa.event === 'Finished') {
        padaProgres({ tahap: 'unduh', persentase: 100, pesan: 'Unduhan selesai. Menyiapkan pemasangan...' })
      }
    })
  }
  catch (galat) {
    throw new Error(`Unduhan pembaruan gagal. ${galat?.message || String(galat)}`)
  }

  padaProgres({ tahap: 'pasang', persentase: 100, pesan: 'Memasang pembaruan...' })

  try {
    await panggilTauri('hentikan_sidecar')
  }
  catch (galat) {
    // Versi lama mungkin belum punya perintah ini; pemasangan tetap dicoba.
    console.warn('Sidecar gagal dihentikan sebelum pemasangan:', galat)
  }

  try {
    await pembaruan.install()
  }
  catch (galat) {
    throw new Error(`Pembaruan gagal dipasang. ${galat?.message || String(galat)}`)
  }

  try {
    const { relaunch } = await import('@tauri-apps/plugin-process')

    await relaunch()
  }
  catch {
    // Pemasang Windows sudah menutup aplikasi; pengguna dapat membukanya sendiri.
  }
}
