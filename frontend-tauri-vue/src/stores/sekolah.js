import { reactive } from 'vue';
import http from '../services/api';

export const sekolah = reactive({
    data: null,
    sedangMuat: false,
});

/** Ambil pengaturan sekolah dari backend. */
export async function muatSekolah() {
    sekolah.sedangMuat = true;
    try {
        const respon = await http.get('/pengaturan-sekolah');
        sekolah.data = respon.data.data;
        return sekolah.data;
    } finally {
        sekolah.sedangMuat = false;
    }
}

/** Simpan perubahan pengaturan sekolah dan kembalikan data yang sudah tersimpan. */
export async function simpanSekolah(data) {
    const respon = await http.put('/pengaturan-sekolah', data);
    sekolah.data = respon.data.data;
    return sekolah.data;
}

/** URL gambar yang disimpan di storage/public. */
export function urlGambar(path) {
    if (!path) return '';
    if (/^https?:\/\//.test(path)) return path;
    return `/storage/${path}`;
}
