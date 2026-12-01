import { computed, reactive } from 'vue';
import http, { KUNCI_PENGGUNA, KUNCI_TOKEN, pasangPenanganSesiBerakhir } from '../services/api';

function bacaPenyimpanan() {
    try {
        return JSON.parse(localStorage.getItem(KUNCI_PENGGUNA) || 'null');
    } catch {
        return null;
    }
}

export const auth = reactive({
    token: localStorage.getItem(KUNCI_TOKEN) || '',
    pengguna: bacaPenyimpanan(),
});

export const sudahMasuk = computed(() => Boolean(auth.token));

/** Hapus sesi di perangkat sekaligus di state reaktif. */
export function hapusSesiLokal() {
    auth.token = '';
    auth.pengguna = null;
    localStorage.removeItem(KUNCI_TOKEN);
    localStorage.removeItem(KUNCI_PENGGUNA);
}

// Interceptor API memanggil ini bila server menolak token (401).
pasangPenanganSesiBerakhir(hapusSesiLokal);

function simpanSesi(data) {
    auth.token = data.token;
    auth.pengguna = data.pengguna;
    localStorage.setItem(KUNCI_TOKEN, data.token);
    localStorage.setItem(KUNCI_PENGGUNA, JSON.stringify(data.pengguna));
}

/** Cek apakah pendaftaran akun pertama masih tersedia. */
export async function statusPendaftaran() {
    const respon = await http.get('/register/status');
    return respon.data;
}

/** Masuk dengan akun tunggal. */
export async function masuk(kredensial) {
    const respon = await http.post('/login', kredensial);
    simpanSesi(respon.data.data);
    return respon.data;
}

/** Daftar sekaligus isi data sekolah pada pemakaian pertama. */
export async function daftar(data) {
    const respon = await http.post('/register', data);
    simpanSesi(respon.data.data);
    return respon.data;
}

/** Keluar dan hapus sesi lokal. */
export async function keluar() {
    try {
        await http.post('/logout');
    } catch {
        // Token yang sudah kedaluwarsa tetap dihapus dari perangkat.
    }
    hapusSesiLokal();
}

/** Ganti kata sandi akun. */
export async function gantiPassword(data) {
    const respon = await http.post('/ganti-password', data);
    return respon.data;
}

/** Perbarui nama dan nama pengguna, lalu sesuaikan data yang tersimpan di perangkat. */
export async function perbaruiAkun(data) {
    const respon = await http.put('/akun', data);
    auth.pengguna = respon.data.data.pengguna;
    localStorage.setItem(KUNCI_PENGGUNA, JSON.stringify(auth.pengguna));
    return respon.data;
}
