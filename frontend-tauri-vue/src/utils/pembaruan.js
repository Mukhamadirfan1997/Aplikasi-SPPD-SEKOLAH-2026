/**
 * Alur pembaruan aplikasi desktop lewat GitHub Releases.
 *
 * Semua panggilan plugin hanya dijalankan di dalam Tauri. Di browser (akses
 * LAN) tombol pembaruan tidak dipakai karena pembaruan dipasang pada komputer
 * utama, bukan pada perangkat yang membuka lewat browser.
 */
import http from '@/services/api'
import { adalahTauri } from './tauri'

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
 * selesai lebih dulu.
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
    await pembaruan.downloadAndInstall((peristiwa) => {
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
        padaProgres({ tahap: 'pasang', persentase: 100, pesan: 'Memasang pembaruan...' })
      }
    })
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
