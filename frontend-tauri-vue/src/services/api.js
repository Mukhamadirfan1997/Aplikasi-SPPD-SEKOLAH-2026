import axios from 'axios';

const KUNCI_TOKEN = 'sppd_token';
const KUNCI_PENGGUNA = 'sppd_pengguna';
const KUNCI_URL_API = 'sppd_api_url';

/**
 * Alamat API diambil dari pengaturan lokal, lalu .env, lalu relatif /api.
 * Tidak ada alamat localhost yang ditanam di dalam kode.
 */
export function ambilUrlApi() {
    return localStorage.getItem(KUNCI_URL_API) || import.meta.env.VITE_API_URL || '/api';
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
 * Unduh berkas dari endpoint yang memerlukan token (template, backup, dan sejenisnya).
 */
export async function unduhBerkas(path, namaBerkas = '') {
    const respon = await http.get(path, { responseType: 'blob' });
    const dariHeader = /filename="?([^";]+)"?/i.exec(respon.headers['content-disposition'] || '')?.[1];
    const url = URL.createObjectURL(respon.data);
    const tautan = document.createElement('a');
    tautan.href = url;
    tautan.download = namaBerkas || dariHeader || 'unduhan';
    document.body.appendChild(tautan);
    tautan.click();
    tautan.remove();
    URL.revokeObjectURL(url);
}

export { KUNCI_TOKEN, KUNCI_PENGGUNA, KUNCI_URL_API };
export default http;
