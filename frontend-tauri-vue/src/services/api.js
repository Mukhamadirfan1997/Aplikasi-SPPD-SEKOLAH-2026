import axios from 'axios';
import { dialogTauri, panggilTauri } from '@/utils/tauri';

const KUNCI_TOKEN = 'sppd_token';
const KUNCI_PENGGUNA = 'sppd_pengguna';
const KUNCI_URL_API = 'sppd_api_url';

/**
 * Alamat API diambil dari alamat runtime Tauri bila tersedia. Alamat localhost
 * yang tersimpan diabaikan karena port server dapat berubah setelah pemasangan
 * ulang; alamat LAN yang disimpan pengguna tetap dihormati. Tanpa runtime,
 * alamat lokal dipakai, lalu .env, lalu relatif /api.
 */
export function ambilUrlApi() {
    const runtime = typeof window !== 'undefined' ? window.__SPPD_API_URL__ : ''
    const tersimpan = typeof localStorage !== 'undefined' ? (localStorage.getItem(KUNCI_URL_API) || '') : ''
    const alamatLokal = /^https?:\/\/(localhost|127\.0\.0\.1)(:\d+)?(\/|$)/i.test(tersimpan)

    if (runtime) {
        return alamatLokal ? runtime : tersimpan || runtime
    }

    return tersimpan || import.meta.env.VITE_API_URL || '/api';
}

/**
 * Simpan alamat API baru (dipakai saat aplikasi Tauri dipindah ke IP lain).
 */
export function aturUrlApi(url) {
    const bersih = String(url || '').trim().replace(/\/+$/, '');
    if (!bersih) {
        localStorage.removeItem(KUNCI_URL_API);
    } else {
        localStorage.setItem(KUNCI_URL_API, bersih);
    }
    http.defaults.baseURL = ambilUrlApi();
}

// Penangan sesi dipasang oleh store auth dan router, supaya status reaktif
// tetap sinkron dengan localStorage ketika token kedaluwarsa.
let penanganSesiBerakhir = null;
let penanganPerluLogin = null;

/** Daftarkan penangan saat token tidak lagi berlaku. */
export function pasangPenanganSesiBerakhir(fungsi) {
    penanganSesiBerakhir = fungsi;
}

/** Daftarkan penangan untuk mengarahkan pengguna ke halaman masuk. */
export function pasangPenanganPerluLogin(fungsi) {
    penanganPerluLogin = fungsi;
}

const http = axios.create({
    baseURL: ambilUrlApi(),
    timeout: 20000,
});

http.interceptors.request.use((konfigurasi) => {
    konfigurasi.baseURL = ambilUrlApi();
    const token = localStorage.getItem(KUNCI_TOKEN);
    if (token) {
        konfigurasi.headers.Authorization = `Bearer ${token}`;
    }
    return konfigurasi;
});

http.interceptors.response.use(
    (respon) => respon,
    (kesalahan) => {
        const data = kesalahan.response?.data || {};
        const pesan = data.pesan || kesalahan.message || 'Terjadi kesalahan pada aplikasi.';
        const kesalahanValidasi = data.kesalahan || {};

        if (kesalahan.response?.status === 401 && !String(kesalahan.config?.url).includes('/login')) {
            if (penanganSesiBerakhir) penanganSesiBerakhir();
            if (penanganPerluLogin) penanganPerluLogin();
        }

        return Promise.reject({
            pesan,
            kesalahan: kesalahanValidasi,
            status: kesalahan.response?.status || 0,
        });
    },
);

/**
 * Simpan blob yang sudah diterima. Di aplikasi Tauri, pengguna memilih sendiri
 * lokasi dan nama berkas lewat dialog simpan; di browser tetap memakai unduhan
 * bawaan. Mengembalikan true bila berkas disimpan, false bila dibatalkan.
 */
export async function simpanBlob(data, namaBerkas = 'unduhan') {
    const dialog = await dialogTauri();

    if (dialog) {
        const ekstensi = String(namaBerkas).split('.').pop().toLowerCase();
        const adaEkstensi = ekstensi && `.${ekstensi}` !== String(namaBerkas).toLowerCase();
        const pilihan = await dialog.save({
            title: 'Simpan berkas',
            defaultPath: namaBerkas,
            filters: adaEkstensi
                ? [{ name: `Berkas ${ekstensi.toUpperCase()} (.${ekstensi})`, extensions: [ekstensi] }]
                : [],
        });
        const lokasi = typeof pilihan === 'string' ? pilihan : pilihan?.path;

        if (!lokasi) return false;

        const byte = typeof data?.arrayBuffer === 'function'
            ? new Uint8Array(await data.arrayBuffer())
            : new Uint8Array(data instanceof ArrayBuffer ? data : await new Response(data).arrayBuffer());

        await panggilTauri('simpan_berkas_unduhan', { path: lokasi, isi: Array.from(byte) });
        return true;
    }

    const url = URL.createObjectURL(data);
    const tautan = document.createElement('a');
    tautan.href = url;
    tautan.download = namaBerkas;
    document.body.appendChild(tautan);
    tautan.click();
    tautan.remove();
    URL.revokeObjectURL(url);
    return true;
}

/**
 * Unduh berkas dari endpoint yang memerlukan token (template, backup, dll).
 * Opsi menerima `metode`, `data`, dan konfigurasi axios lain.
 */
export async function unduhBerkas(path, namaBerkas = '', opsi = {}) {
    const { metode = 'get', ...konfigurasi } = opsi;
    const respon = await http.request({
        url: path,
        method: metode,
        responseType: 'blob',
        ...konfigurasi,
    });
    const dariHeader = /filename="?([^";]+)"?/i.exec(respon.headers['content-disposition'] || '')?.[1];
    return simpanBlob(respon.data, namaBerkas || dariHeader || 'unduhan');
}

export { KUNCI_TOKEN, KUNCI_PENGGUNA, KUNCI_URL_API };
export default http;
