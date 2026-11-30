<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import { useRouter } from 'vue-router';
import AksiBaris from '@/components/AksiBaris.vue';
import DialogEkspor from '@/components/DialogEkspor.vue';
import http from '@/services/api';
import { muatSekolah, sekolah } from '@/stores/sekolah';
import { bukaUrl } from '@/utils/tauri';

const hariIni = new Date().toISOString().slice(0, 10);
const router = useRouter();

const daftar = ref([]);
const daftarSurat = ref([]);
const meta = reactive({ current_page: 1, last_page: 1, total: 0 });
const cari = ref('');
const filterSurat = ref('');
const halaman = ref(1);
const sedangMuat = ref(false);
const pesanError = ref('');
const pesanBerhasil = ref('');

const formTampil = ref(false);
const sppdDipilih = ref(null);
const sedangMenyimpan = ref(false);
const kesalahanForm = ref({});
const suratDetail = ref(null);
const dataSppd = ref(null);

const detailTampil = ref(false);
const detail = ref(null);

const eksporTampil = ref(false);
const eksporSurat = ref(null);

// Hanya kolom override yang disimpan. Nilai kosong berarti mengikuti Surat Tugas.
const form = reactive({
    surat_tugas_id: '',
    surat_tugas_tujuan_id: '',
    nomor_sppd: '',
    lembar_ke: '',
    kode_no: '',
    alat_angkut: '',
    tempat_berangkat: '',
    tanggal_berangkat: '',
    tanggal_kembali: '',
    instansi_beban: '',
    mata_anggaran: '',
    keterangan_lain: '',
    tempat_dikeluarkan: '',
    tanggal_dikeluarkan: '',
    tembusan_sppd: '',
    pengikut: [],
});

const daftarTersaring = computed(() => {
    const kata = cari.value.trim().toLowerCase();
    if (!kata) return daftar.value;
    return daftar.value.filter(
        (sppd) => String(sppd.nomor_sppd || '').toLowerCase().includes(kata)
            || (sppd.pegawai_bersama || []).some(p => p.nama.toLowerCase().includes(kata)),
    );
});

const tujuanSurat = computed(() => suratDetail.value?.tujuan || []);
const tujuanTerpilih = computed(
    () => tujuanSurat.value.find(t => Number(t.id) === Number(form.surat_tugas_tujuan_id)) || null,
);

const urutanTujuan = computed(() => {
    const indeks = tujuanSurat.value.findIndex(t => Number(t.id) === Number(form.surat_tugas_tujuan_id));
    return indeks >= 0 ? indeks + 1 : 1;
});

const pegawaiTujuan = computed(() => {
    const daftarPegawai = suratDetail.value?.pegawai || [];
    const utama = tujuanSurat.value[0];
    if (!form.surat_tugas_tujuan_id) return daftarPegawai;
    return daftarPegawai.filter((pegawai) => {
        const id = pegawai.surat_tugas_tujuan_id;
        if (!id) return Number(utama?.id) === Number(form.surat_tugas_tujuan_id);
        return Number(id) === Number(form.surat_tugas_tujuan_id);
    });
});

const lamaHari = computed(() => {
    const mulai = form.tanggal_berangkat || suratDetail.value?.tanggal_pelaksanaan;
    const selesai = form.tanggal_kembali || suratDetail.value?.tanggal_selesai || mulai;
    if (!mulai) return 1;
    const awal = new Date(mulai);
    const akhir = new Date(selesai || mulai);
    const selisih = Math.round((akhir - awal) / 86400000) + 1;
    return selisih > 0 ? selisih : 1;
});

// Nilai turunan untuk pratinjau. Saat mengubah SPPD, nilai efektif dari API dipakai.
const turunan = computed(() => {
    if (dataSppd.value && sppdDipilih.value) {
        return {
            nomor_sppd: dataSppd.value.nomor_sppd,
            lembar_ke: dataSppd.value.lembar_ke,
            tempat_tujuan: dataSppd.value.tempat_tujuan,
            pejabat_nama: dataSppd.value.pejabat_nama,
            pejabat_nip: dataSppd.value.pejabat_nip,
            tempat_berangkat: dataSppd.value.tempat_berangkat,
            tempat_dikeluarkan: dataSppd.value.tempat_dikeluarkan,
            tanggal_berangkat: dataSppd.value.tanggal_berangkat,
            tanggal_kembali: dataSppd.value.tanggal_kembali,
            tanggal_dikeluarkan: dataSppd.value.tanggal_dikeluarkan,
            lama_perjalanan_teks: dataSppd.value.lama_perjalanan_teks,
        };
    }
    return {
        nomor_sppd: suratDetail.value?.nomor_surat_tugas || '',
        lembar_ke: String(urutanTujuan.value),
        tempat_tujuan: tujuanTerpilih.value?.nama_tempat || '',
        pejabat_nama: tujuanTerpilih.value?.pejabat_nama || '',
        pejabat_nip: tujuanTerpilih.value?.pejabat_nip || '',
        tempat_berangkat: sekolah.data?.nama_sekolah || '',
        tempat_dikeluarkan: sekolah.data?.tempat_dikeluarkan || '',
        tanggal_berangkat: suratDetail.value?.tanggal_pelaksanaan || '',
        tanggal_kembali: suratDetail.value?.tanggal_selesai || suratDetail.value?.tanggal_pelaksanaan || '',
        tanggal_dikeluarkan: suratDetail.value?.tanggal_surat || '',
        lama_perjalanan_teks: `${lamaHari.value} hari`,
    };
});

function nilaiAtauTurunan(kunci) {
    return form[kunci] || turunan.value[kunci] || '';
}

async function ambilSemua(path) {
    const awal = await http.get(path, { params: { page: 1 } });
    const semua = [...awal.data.data];
    for (let halamanBerikut = 2; halamanBerikut <= awal.data.meta.last_page; halamanBerikut++) {
        const lanjutan = await http.get(path, { params: { page: halamanBerikut } });
        semua.push(...lanjutan.data.data);
    }
    return semua;
}

async function muatDaftar() {
    sedangMuat.value = true;
    pesanError.value = '';
    try {
        const respon = await http.get('/sppd', {
            params: { page: halaman.value, surat_tugas_id: filterSurat.value || undefined },
        });
        daftar.value = respon.data.data;
        meta.current_page = respon.data.meta.current_page;
        meta.last_page = respon.data.meta.last_page;
        meta.total = respon.data.meta.total;
    } catch (gagal) {
        pesanError.value = gagal.pesan || 'Gagal memuat data SPPD.';
    } finally {
        sedangMuat.value = false;
    }
}

async function muatPendukung() {
    try {
        [daftarSurat.value] = await Promise.all([ambilSemua('/surat-tugas')]);
        await muatSekolah();
    } catch (gagal) {
        pesanError.value = gagal.pesan || 'Gagal memuat data pendukung SPPD.';
    }
}

async function muatSurat(id, pertahankanTujuan = false) {
    const tujuanSebelumnya = form.surat_tugas_tujuan_id;
    suratDetail.value = null;
    if (!id) {
        form.surat_tugas_tujuan_id = '';
        return;
    }
    try {
        const respon = await http.get(`/surat-tugas/${id}`);
        suratDetail.value = respon.data.data;
        const daftarTujuan = suratDetail.value.tujuan || [];
        if (pertahankanTujuan && daftarTujuan.some(t => Number(t.id) === Number(tujuanSebelumnya))) {
            form.surat_tugas_tujuan_id = Number(tujuanSebelumnya);
        } else {
            form.surat_tugas_tujuan_id = daftarTujuan[0]?.id || '';
        }
    } catch (gagal) {
        pesanError.value = gagal.pesan || 'Gagal memuat tujuan surat tugas.';
    }
}

async function pilihSurat() {
    sppdDipilih.value = null;
    dataSppd.value = null;
    await muatSurat(form.surat_tugas_id);
}

function isiForm(data) {
    form.surat_tugas_id = data?.surat_tugas_id ?? '';
    form.surat_tugas_tujuan_id = data?.surat_tugas_tujuan_id ?? '';
    form.nomor_sppd = data?.nilai_override?.nomor_sppd ?? '';
    form.lembar_ke = data?.nilai_override?.lembar_ke ?? '';
    form.kode_no = data?.kode_no ?? '';
    form.alat_angkut = data?.alat_angkut ?? '';
    form.tempat_berangkat = data?.nilai_override?.tempat_berangkat ?? '';
    form.tanggal_berangkat = data?.nilai_override?.tanggal_berangkat ?? '';
    form.tanggal_kembali = data?.nilai_override?.tanggal_kembali ?? '';
    form.instansi_beban = data?.instansi_beban ?? '';
    form.mata_anggaran = data?.mata_anggaran ?? '';
    form.keterangan_lain = data?.keterangan_lain ?? '';
    form.tempat_dikeluarkan = data?.nilai_override?.tempat_dikeluarkan ?? '';
    form.tanggal_dikeluarkan = data?.nilai_override?.tanggal_dikeluarkan ?? '';
    form.tembusan_sppd = data?.tembusan_sppd ?? '';
    form.pengikut = (data?.pengikut || []).map((item) => ({
        nama: item.nama || '',
        umur: item.umur ?? null,
        hubungan_keterangan: item.hubungan_keterangan || '',
    }));
}

async function buatBaru() {
    sppdDipilih.value = null;
    dataSppd.value = null;
    isiForm(null);
    form.alat_angkut = 'Sepeda Motor';
    form.instansi_beban = sekolah.data?.nama_sekolah || '';
    form.mata_anggaran = 'BOSP';
    kesalahanForm.value = {};
    formTampil.value = true;
    if (daftarSurat.value.length) {
        form.surat_tugas_id = daftarSurat.value[0].id;
        await muatSurat(form.surat_tugas_id);
    }
}

async function ubah(sppd) {
    pesanError.value = '';
    try {
        const respon = await http.get(`/sppd/${sppd.id}`);
        sppdDipilih.value = sppd;
        dataSppd.value = respon.data.data;
        isiForm(respon.data.data);
        kesalahanForm.value = {};
        formTampil.value = true;
        if (form.surat_tugas_id) {
            await muatSurat(form.surat_tugas_id, true);
        }
    } catch (gagal) {
        pesanError.value = gagal.pesan || 'Gagal memuat detail SPPD.';
    }
}

function kosongkan(kunci) {
    form[kunci] = '';
}

function kembaliKeSuratTugas() {
    ['nomor_sppd', 'lembar_ke', 'tempat_berangkat', 'tempat_dikeluarkan',
        'tanggal_berangkat', 'tanggal_kembali', 'tanggal_dikeluarkan'].forEach(kosongkan);
}

function bukaSuratTugas() {
    if (form.surat_tugas_id) {
        router.push({ path: '/surat-tugas', query: { ubah: form.surat_tugas_id } });
    } else {
        router.push('/surat-tugas');
    }
}

function payload() {
    return {
        surat_tugas_id: form.surat_tugas_id,
        surat_tugas_tujuan_id: form.surat_tugas_tujuan_id || null,
        nomor_sppd: form.nomor_sppd || null,
        lembar_ke: form.lembar_ke || null,
        kode_no: form.kode_no || null,
        alat_angkut: form.alat_angkut || null,
        tempat_berangkat: form.tempat_berangkat || null,
        tanggal_berangkat: form.tanggal_berangkat || null,
        tanggal_kembali: form.tanggal_kembali || null,
        instansi_beban: form.instansi_beban || null,
        mata_anggaran: form.mata_anggaran || null,
        keterangan_lain: form.keterangan_lain || null,
        tempat_dikeluarkan: form.tempat_dikeluarkan || null,
        tanggal_dikeluarkan: form.tanggal_dikeluarkan || null,
        tembusan_sppd: form.tembusan_sppd || null,
        pengikut: form.pengikut
            .filter((item) => item.nama)
            .map((item) => ({
                nama: item.nama,
                umur: item.umur === '' || item.umur === null ? null : Number(item.umur),
                hubungan_keterangan: item.hubungan_keterangan,
            })),
    };
}

async function simpan() {
    sedangMenyimpan.value = true;
    pesanError.value = '';
    kesalahanForm.value = {};
    try {
        if (sppdDipilih.value?.id) {
            await http.put(`/sppd/${sppdDipilih.value.id}`, payload());
            pesanBerhasil.value = 'SPPD berhasil diperbarui.';
        } else {
            await http.post('/sppd', payload());
            pesanBerhasil.value = 'SPPD berhasil ditambahkan.';
        }
        formTampil.value = false;
        await muatDaftar();
    } catch (gagal) {
        if (gagal.status === 409) {
            pesanError.value = gagal.pesan || 'SPPD untuk tujuan ini sudah ada.';
        } else {
            kesalahanForm.value = gagal.kesalahan || {};
            pesanError.value = gagal.pesan || 'Gagal menyimpan SPPD.';
        }
    } finally {
        sedangMenyimpan.value = false;
    }
}

async function lihat(sppd) {
    pesanError.value = '';
    try {
        const respon = await http.get(`/sppd/${sppd.id}`);
        detail.value = respon.data.data;
        detailTampil.value = true;
    } catch (gagal) {
        pesanError.value = gagal.pesan || 'Gagal memuat detail SPPD.';
    }
}

async function hapus(sppd) {
    try {
        await http.delete(`/sppd/${sppd.id}`);
        pesanBerhasil.value = 'SPPD berhasil dihapus.';
        await muatDaftar();
    } catch (gagal) {
        pesanError.value = gagal.pesan || 'Gagal menghapus SPPD.';
    }
}

async function hitungUlang(sppd) {
    pesanError.value = '';
    try {
        await http.post(`/surat-tugas/${sppd.surat_tugas_id}/buat-sppd`, { perbarui: true });
        pesanBerhasil.value = 'Nilai SPPD dihitung ulang dari Surat Tugas.';
        await muatDaftar();
    } catch (gagal) {
        pesanError.value = gagal.pesan || 'Gagal menghitung ulang SPPD.';
    }
}

/* Aksi utama: Lihat, Ubah, Cetak. Menu: Ekspor, Hitung ulang, Hapus. */
function aksiUtamaSppd(sppd) {
    return [
        { kunci: 'lihat', ikon: 'bx-show', label: 'Lihat' },
        { kunci: 'ubah', ikon: 'bx-edit', label: 'Ubah' },
        { kunci: 'cetak', ikon: 'bx-printer', label: 'Cetak' },
    ];
}

function aksiMenuSppd() {
    return [
        { kunci: 'ekspor', ikon: 'bx-download', label: 'Ekspor' },
        { kunci: 'hitung-ulang', ikon: 'bx-refresh', label: 'Hitung ulang' },
        { kunci: 'hapus', ikon: 'bx-trash', label: 'Hapus', bahaya: true },
    ];
}

function jalankanAksiSppd(sppd, kunci) {
    if (kunci === 'lihat') return lihat(sppd);
    if (kunci === 'ubah') return ubah(sppd);
    if (kunci === 'cetak') return cetakSppd(sppd);
    if (kunci === 'ekspor') return bukaEkspor(sppd);
    if (kunci === 'hitung-ulang') return hitungUlang(sppd);
    if (kunci === 'hapus') return hapus(sppd);
}

function bukaEkspor(sppd) {
    pesanError.value = '';
    eksporSurat.value = sppd;
    eksporTampil.value = true;
}

function eksporBerhasil(pesan) {
    pesanBerhasil.value = pesan;
}

async function cetakSppd(sppd) {
    pesanError.value = '';
    try {
        const respon = await http.get(`/surat-tugas/${sppd.surat_tugas_id}/cetak`, { params: { dokumen: 'sppd', langsung: 1 } });
        await bukaUrl(respon.data.data.url_pratinjau);
    } catch (gagal) {
        pesanError.value = gagal.pesan || 'Gagal menyiapkan pratinjau cetak.';
    }
}

function cariUlang() {
    halaman.value = 1;
    muatDaftar();
}

function pindahHalaman(langkah) {
    const baru = halaman.value + langkah;
    if (baru < 1 || baru > meta.last_page) return;
    halaman.value = baru;
    muatDaftar();
}

function pesanField(kunci) {
    return kesalahanForm.value[kunci]?.[0] || '';
}

function pesanValidasi(kunci) {
    const pesan = pesanField(kunci);
    return pesan ? [pesan] : [];
}

function namaPegawai(sppd) {
    const daftarPegawai = sppd.pegawai_bersama || [];
    return daftarPegawai.length
        ? daftarPegawai.map(pegawai => pegawai.nama).join(', ')
        : sppd.pegawai?.nama || '-';
}

onMounted(async () => {
    await Promise.all([muatDaftar(), muatPendukung()]);
});
</script>

<template>
  <div>
    <VRow>
      <VCol cols="12">
        <div class="d-flex flex-wrap align-center justify-space-between gap-3 mb-4">
          <div>
            <h1 class="text-h5 font-weight-bold">SPPD</h1>
            <p class="text-body-2 text-medium-emphasis mb-0">Total {{ meta.total }} SPPD.</p>
          </div>
          <VBtn color="primary" prepend-icon="bx-plus" @click="buatBaru">
            Tambah SPPD
          </VBtn>
        </div>
      </VCol>

      <VCol cols="12">
        <VAlert v-if="pesanBerhasil" type="success" variant="tonal" class="mb-4">
          {{ pesanBerhasil }}
        </VAlert>
        <VAlert v-if="pesanError" type="error" variant="tonal" class="mb-4">
          {{ pesanError }}
        </VAlert>
      </VCol>

      <VCol cols="12">
        <VCard>
          <VCardText>
            <VRow>
              <VCol cols="12" sm="6" md="4">
                <VTextField
                  v-model="cari"
                  label="Cari nomor SPPD atau pegawai"
                  placeholder="Cari nomor SPPD atau pegawai..."
                  clearable
                  @keyup.enter="cariUlang"
                />
              </VCol>
              <VCol cols="12" sm="6" md="4">
                <VSelect
                  v-model="filterSurat"
                  :items="[{ id: '', nomor_surat_tugas: 'Semua surat tugas' }, ...daftarSurat]"
                  item-title="nomor_surat_tugas"
                  item-value="id"
                  label="Surat tugas"
                  @update:model-value="cariUlang"
                />
              </VCol>
              <VCol cols="12" sm="6" md="4" class="d-flex align-end">
                <VBtn variant="tonal" @click="cariUlang">
                  Terapkan
                </VBtn>
              </VCol>
            </VRow>

            <div class="overflow-x-auto d-none d-md-block mt-4">
              <VTable density="compact" class="text-body-2" style="min-width: 1080px;">
                <thead>
                  <tr>
                    <th class="text-left">Nomor SPPD</th>
                    <th class="text-left">Lembar ke</th>
                    <th class="text-left">Pegawai</th>
                    <th class="text-left">Tujuan</th>
                    <th class="text-left">Surat Tugas</th>
                    <th class="text-left">Perjalanan</th>
                    <th class="text-left">Lama</th>
                    <th class="text-left">Pengikut</th>
                    <th class="text-right">Aksi</th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-if="sedangMuat">
                    <td colspan="9" class="text-center pa-4">Memuat data...</td>
                  </tr>
                  <tr v-else-if="!daftarTersaring.length">
                    <td colspan="9" class="text-center pa-4">
                      Belum ada SPPD. Buat dari halaman Surat Tugas atau tambah manual.
                    </td>
                  </tr>
                  <template v-else>
                    <tr v-for="sppd in daftarTersaring" :key="sppd.id">
                      <td class="font-weight-medium">{{ sppd.nomor_sppd }}</td>
                      <td>{{ sppd.lembar_ke || '-' }}</td>
                      <td>{{ namaPegawai(sppd) }}</td>
                      <td>{{ sppd.tempat_tujuan || '-' }}</td>
                      <td>{{ sppd.surat_tugas?.nomor_surat_tugas || '-' }}</td>
                      <td class="text-caption">{{ sppd.tanggal_berangkat }} s/d {{ sppd.tanggal_kembali }}</td>
                      <td>{{ sppd.lama_perjalanan_hari }} hari</td>
                      <td>{{ sppd.jumlah_pengikut ?? sppd.pengikut?.length ?? 0 }}</td>
                      <td class="text-end">
                        <AksiBaris
                          :aksi-utama="aksiUtamaSppd(sppd)"
                          :aksi-menu="aksiMenuSppd()"
                          :nama-data="sppd.nomor_sppd"
                          dampak-hapus="Pengikut dan rincian biaya pada SPPD ini ikut terhapus."
                          @aksi="kunci => jalankanAksiSppd(sppd, kunci)"
                        />
                      </td>
                    </tr>
                  </template>
                </tbody>
              </VTable>
            </div>

            <div class="d-md-none mt-4">
              <p v-if="sedangMuat" class="text-center text-body-2 text-medium-emphasis pa-4">Memuat data...</p>
              <p v-else-if="!daftarTersaring.length" class="text-center text-body-2 text-medium-emphasis pa-4">
                Belum ada SPPD. Buat dari halaman Surat Tugas atau tambah manual.
              </p>
              <template v-else>
                <VCard v-for="sppd in daftarTersaring" :key="sppd.id" variant="outlined" class="mb-3">
                  <VCardText>
                    <div class="d-flex align-start justify-space-between gap-2">
                      <span class="font-weight-semibold">{{ sppd.nomor_sppd }}</span>
                      <VChip size="small" color="primary" variant="tonal">
                        Lembar {{ sppd.lembar_ke || '-' }} · {{ sppd.lama_perjalanan_hari }} hari
                      </VChip>
                    </div>
                    <p class="text-body-2 mt-1 mb-2">{{ namaPegawai(sppd) }}</p>
                    <div class="text-caption text-medium-emphasis">
                      <div><strong>Tujuan:</strong> {{ sppd.tempat_tujuan || '-' }}</div>
                      <div><strong>Surat:</strong> {{ sppd.surat_tugas?.nomor_surat_tugas || '-' }}</div>
                      <div><strong>Perjalanan:</strong> {{ sppd.tanggal_berangkat }} s/d {{ sppd.tanggal_kembali }}</div>
                    </div>
                    <div class="d-flex justify-end mt-2 pt-2 border-top">
                      <AksiBaris
                        :aksi-utama="aksiUtamaSppd(sppd)"
                        :aksi-menu="aksiMenuSppd()"
                        :nama-data="sppd.nomor_sppd"
                        dampak-hapus="Pengikut dan rincian biaya pada SPPD ini ikut terhapus."
                        @aksi="kunci => jalankanAksiSppd(sppd, kunci)"
                      />
                    </div>
                  </VCardText>
                </VCard>
              </template>
            </div>

            <div class="d-flex flex-wrap align-center justify-space-between gap-2 mt-4 text-body-2 text-medium-emphasis">
              <span>Halaman {{ meta.current_page }} dari {{ meta.last_page }}</span>
              <div class="d-flex gap-2">
                <VBtn size="small" variant="tonal" :disabled="meta.current_page <= 1" @click="pindahHalaman(-1)">
                  Sebelumnya
                </VBtn>
                <VBtn size="small" variant="tonal" :disabled="meta.current_page >= meta.last_page" @click="pindahHalaman(1)">
                  Berikutnya
                </VBtn>
              </div>
            </div>
          </VCardText>
        </VCard>
      </VCol>
    </VRow>

    <VDialog v-model="formTampil" max-width="1000" scrollable>
      <VCard>
        <VCardItem>
          <VCardTitle>{{ sppdDipilih?.id ? 'Ubah SPPD' : 'Tambah SPPD' }}</VCardTitle>
        </VCardItem>
        <VDivider />
        <VCardText>
          <VAlert v-if="pesanError" type="error" variant="tonal" class="mb-4">
            {{ pesanError }}
          </VAlert>

          <VAlert color="info" variant="tonal" density="compact" prepend-icon="bx-info-circle" class="mb-4">
            Nilai bertanda <strong>turunan</strong> diambil dari Surat Tugas. Isi kolom override hanya bila
            SPPD ini perlu berbeda; kosongkan untuk mengikuti Surat Tugas.
          </VAlert>

          <VRow>
            <VCol cols="12" sm="6">
              <VSelect
                v-model="form.surat_tugas_id"
                :items="[{ id: '', nomor_surat_tugas: 'Pilih surat tugas' }, ...daftarSurat]"
                :item-title="(surat) => surat.id ? `${surat.nomor_surat_tugas} — ${surat.maksud || ''}` : surat.nomor_surat_tugas"
                item-value="id"
                label="Surat tugas *"
                :error-messages="pesanValidasi('surat_tugas_id')"
                @update:model-value="pilihSurat"
              />
            </VCol>
            <VCol cols="12" sm="6">
              <VSelect
                v-model="form.surat_tugas_tujuan_id"
                :items="tujuanSurat"
                item-title="nama_tempat"
                item-value="id"
                label="Tujuan SPPD *"
                :error-messages="pesanValidasi('surat_tugas_tujuan_id')"
                :disabled="!tujuanSurat.length"
              />
            </VCol>

            <VCol cols="12">
              <div class="border rounded pa-3">
                <div class="d-flex flex-wrap align-center justify-space-between gap-2 mb-1">
                  <div class="text-subtitle-2 font-weight-medium">Dari Surat Tugas (read-only)</div>
                  <VBtn
                    size="x-small"
                    variant="text"
                    color="primary"
                    prepend-icon="bx-link-external"
                    @click="bukaSuratTugas"
                  >
                    Ubah di Surat Tugas
                  </VBtn>
                </div>
                <div class="text-caption text-medium-emphasis mb-1">Pegawai pada tujuan ini (dari Surat Tugas)</div>
                <div v-if="pegawaiTujuan.length" class="d-flex flex-wrap gap-2">
                  <VChip v-for="pegawai in pegawaiTujuan" :key="pegawai.id" variant="tonal" size="small">
                    {{ pegawai.nama }}
                  </VChip>
                </div>
                <p v-else class="text-body-2 text-medium-emphasis mb-0">
                  Belum ada pegawai pada tujuan ini.
                </p>
                <div class="text-caption text-medium-emphasis mt-2">
                  <strong>Tempat tujuan turunan:</strong> {{ turunan.tempat_tujuan || '-' }} ·
                  <strong>Pejabat tujuan:</strong> {{ turunan.pejabat_nama || '-' }}
                  <span v-if="turunan.pejabat_nip"> (NIP. {{ turunan.pejabat_nip }})</span>
                </div>
                <div class="text-caption text-medium-emphasis">
                  <strong>Lama perjalanan turunan:</strong> {{ turunan.lama_perjalanan_teks }}
                </div>
              </div>
            </VCol>

            <VCol cols="12">
              <h3 class="text-subtitle-2 font-weight-medium mb-2">Isian SPPD</h3>
            </VCol>
            <VCol cols="12" sm="6">
              <VTextField v-model="form.kode_no" label="Kode nomor" hint="Isian manual (opsional)." persistent-hint />
            </VCol>
            <VCol cols="12" sm="6">
              <VTextField v-model="form.alat_angkut" label="Alat angkut" />
            </VCol>
            <VCol cols="12" sm="6">
              <VTextField v-model="form.instansi_beban" label="Instansi beban" />
            </VCol>
            <VCol cols="12" sm="6">
              <VTextField v-model="form.mata_anggaran" label="Mata anggaran" />
            </VCol>
            <VCol cols="12">
              <VTextarea v-model="form.keterangan_lain" label="Keterangan lain" rows="2" />
            </VCol>
            <VCol cols="12">
              <VTextarea v-model="form.tembusan_sppd" label="Tembusan SPPD" rows="2" />
            </VCol>

            <VCol cols="12">
              <div class="d-flex flex-wrap align-center justify-space-between gap-2">
                <h3 class="text-subtitle-2 font-weight-medium mb-2">Override nilai turunan (opsional)</h3>
                <VBtn
                  size="x-small"
                  variant="tonal"
                  prepend-icon="bx-reset"
                  @click="kembaliKeSuratTugas"
                >
                  Kembali ke nilai Surat Tugas/otomatis
                </VBtn>
              </div>
            </VCol>
            <VCol cols="12" sm="6">
              <VTextField
                v-model="form.nomor_sppd"
                :label="`Nomor SPPD (turunan: ${turunan.nomor_sppd || '-'})`"
                :hint="form.nomor_sppd ? 'Memakai isian manual.' : 'Mengikuti nomor Surat Tugas.'"
                persistent-hint
                append-inner-icon="bx-reset"
                @click:append-inner="kosongkan('nomor_sppd')"
              />
            </VCol>
            <VCol cols="12" sm="6">
              <VTextField
                v-model="form.lembar_ke"
                :label="`Lembar ke (turunan: ${turunan.lembar_ke || '-'})`"
                :hint="form.lembar_ke ? 'Memakai isian manual. Lembar ke membedakan SPPD dalam satu Surat Tugas.' : 'Mengikuti urutan tujuan. Lembar ke membedakan SPPD dalam satu Surat Tugas.'"
                persistent-hint
                append-inner-icon="bx-reset"
                @click:append-inner="kosongkan('lembar_ke')"
              />
            </VCol>
            <VCol cols="12" sm="6">
              <VTextField
                v-model="form.tempat_berangkat"
                :label="`Tempat berangkat (turunan: ${turunan.tempat_berangkat || '-'})`"
                append-inner-icon="bx-reset"
                @click:append-inner="kosongkan('tempat_berangkat')"
              />
            </VCol>
            <VCol cols="12" sm="6">
              <VTextField
                v-model="form.tempat_dikeluarkan"
                :label="`Tempat dikeluarkan (turunan: ${turunan.tempat_dikeluarkan || '-'})`"
                append-inner-icon="bx-reset"
                @click:append-inner="kosongkan('tempat_dikeluarkan')"
              />
            </VCol>
            <VCol cols="12" sm="6">
              <VTextField
                v-model="form.tanggal_berangkat"
                type="date"
                :label="`Tanggal berangkat (turunan: ${turunan.tanggal_berangkat || '-'})`"
                append-inner-icon="bx-reset"
                @click:append-inner="kosongkan('tanggal_berangkat')"
              />
            </VCol>
            <VCol cols="12" sm="6">
              <VTextField
                v-model="form.tanggal_kembali"
                type="date"
                :label="`Tanggal kembali (turunan: ${turunan.tanggal_kembali || '-'})`"
                :error-messages="pesanValidasi('tanggal_kembali')"
                append-inner-icon="bx-reset"
                @click:append-inner="kosongkan('tanggal_kembali')"
              />
            </VCol>
            <VCol cols="12" sm="6">
              <VTextField
                v-model="form.tanggal_dikeluarkan"
                type="date"
                :label="`Tanggal dikeluarkan (turunan: ${turunan.tanggal_dikeluarkan || '-'})`"
                append-inner-icon="bx-reset"
                @click:append-inner="kosongkan('tanggal_dikeluarkan')"
              />
            </VCol>
          </VRow>

          <VDivider class="mt-5" />
          <div class="d-flex flex-wrap align-center justify-space-between gap-2 mt-4">
            <h3 class="text-subtitle-2 font-weight-medium">Pengikut</h3>
            <VBtn
              size="small"
              variant="tonal"
              prepend-icon="bx-plus"
              @click="form.pengikut.push({ nama: '', umur: null, hubungan_keterangan: '' })"
            >
              Tambah Pengikut
            </VBtn>
          </div>

          <template v-if="form.pengikut.length">
            <VRow v-for="(pengikut, indeks) in form.pengikut" :key="indeks" class="mt-2">
              <VCol cols="12" sm="6" md="3">
                <VTextField
                  v-model="pengikut.nama"
                  label="Nama"
                  :error-messages="pesanValidasi(`pengikut.${indeks}.nama`)"
                />
              </VCol>
              <VCol cols="12" sm="6" md="3">
                <VTextField v-model="pengikut.umur" type="number" min="0" max="120" label="Umur" />
              </VCol>
              <VCol cols="12" sm="6" md="3">
                <VTextField v-model="pengikut.hubungan_keterangan" label="Hubungan / keterangan" />
              </VCol>
              <VCol cols="12" sm="6" md="3" class="d-flex align-end">
                <VBtn color="error" variant="text" size="small" @click="form.pengikut.splice(indeks, 1)">
                  Hapus
                </VBtn>
              </VCol>
            </VRow>
          </template>
          <p v-else class="text-body-2 text-medium-emphasis mt-2">
            Tidak ada pengikut.
          </p>
        </VCardText>
        <VDivider />
        <VCardActions class="justify-end">
          <VBtn variant="tonal" @click="formTampil = false">Batal</VBtn>
          <VBtn
            color="primary"
            :disabled="sedangMenyimpan"
            :loading="sedangMenyimpan"
            :text="sedangMenyimpan ? 'Menyimpan...' : 'Simpan'"
            @click="simpan"
          />
        </VCardActions>
      </VCard>
    </VDialog>

    <VDialog v-model="detailTampil" max-width="800" scrollable>
      <VCard v-if="detail">
        <VCardItem>
          <VCardTitle>Detail SPPD</VCardTitle>
        </VCardItem>
        <VDivider />
        <VCardText>
          <VRow>
            <VCol cols="12" sm="6">
              <span class="text-caption text-medium-emphasis">Nomor</span>
              <p class="font-weight-medium mb-0">{{ detail.nomor_sppd }}</p>
            </VCol>
            <VCol cols="12" sm="6">
              <span class="text-caption text-medium-emphasis">Lembar ke</span>
              <p class="mb-0">{{ detail.lembar_ke || '-' }}</p>
            </VCol>
            <VCol cols="12">
              <span class="text-caption text-medium-emphasis">Pegawai</span>
              <p class="mb-0">
                {{ (detail.pegawai_bersama || []).map(p => p.nama).join(', ') || '-' }}
              </p>
            </VCol>
            <VCol cols="12">
              <span class="text-caption text-medium-emphasis">Surat tugas</span>
              <p class="mb-0">{{ detail.surat_tugas?.nomor_surat_tugas || '-' }}</p>
            </VCol>
            <VCol cols="12">
              <span class="text-caption text-medium-emphasis">Tujuan</span>
              <p class="mb-0">{{ detail.tempat_tujuan }}</p>
            </VCol>
            <VCol cols="12" sm="6">
              <span class="text-caption text-medium-emphasis">Berangkat</span>
              <p class="mb-0">{{ detail.tanggal_berangkat }}</p>
            </VCol>
            <VCol cols="12" sm="6">
              <span class="text-caption text-medium-emphasis">Kembali</span>
              <p class="mb-0">{{ detail.tanggal_kembali }}</p>
            </VCol>
            <VCol cols="12">
              <span class="text-caption text-medium-emphasis">Lama perjalanan</span>
              <p class="mb-0">{{ detail.lama_perjalanan_teks }} ({{ detail.lama_perjalanan_hari }} hari)</p>
            </VCol>
            <VCol cols="12" sm="6">
              <span class="text-caption text-medium-emphasis">Alat angkut</span>
              <p class="mb-0">{{ detail.alat_angkut || '-' }}</p>
            </VCol>
            <VCol cols="12" sm="6">
              <span class="text-caption text-medium-emphasis">Lembar / kode</span>
              <p class="mb-0">{{ detail.lembar_ke || '-' }} / {{ detail.kode_no || '-' }}</p>
            </VCol>
          </VRow>

          <h3 class="text-subtitle-2 font-weight-medium mt-5">Pegawai dalam SPPD</h3>
          <div class="overflow-x-auto mt-2">
            <VTable density="compact" class="text-body-2" style="min-width: 400px;">
              <thead>
                <tr>
                  <th class="text-left">Nama</th>
                  <th class="text-left">NIP</th>
                  <th class="text-left">Jabatan</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="(pegawai, indeks) in detail.pegawai_bersama" :key="indeks">
                  <td>{{ pegawai.nama }}</td>
                  <td>{{ pegawai.nip || '-' }}</td>
                  <td>{{ pegawai.jabatan || '-' }}</td>
                </tr>
              </tbody>
            </VTable>
          </div>

          <h3 class="text-subtitle-2 font-weight-medium mt-5">Pengikut</h3>
          <div class="overflow-x-auto mt-2">
            <VTable density="compact" class="text-body-2" style="min-width: 400px;">
              <thead>
                <tr>
                  <th class="text-left">Nama</th>
                  <th class="text-left">Umur</th>
                  <th class="text-left">Hubungan</th>
                </tr>
              </thead>
              <tbody>
                <tr v-if="!detail.pengikut?.length">
                  <td colspan="3" class="text-center pa-3 text-medium-emphasis">Tidak ada pengikut.</td>
                </tr>
                <tr v-for="(pengikut, indeks) in detail.pengikut" :key="indeks">
                  <td>{{ pengikut.nama }}</td>
                  <td>{{ pengikut.umur ?? '-' }}</td>
                  <td>{{ pengikut.hubungan_keterangan || '-' }}</td>
                </tr>
              </tbody>
            </VTable>
          </div>
        </VCardText>
        <VDivider />
        <VCardActions class="justify-end">
          <VBtn variant="tonal" @click="detailTampil = false">Tutup</VBtn>
        </VCardActions>
      </VCard>
    </VDialog>

    <DialogEkspor
      v-model="eksporTampil"
      :surat-id="eksporSurat?.surat_tugas_id"
      :nomor="eksporSurat?.nomor_sppd || ''"
      :pilihan-awal="['sppd']"
      :jumlah-sppd="1"
      :ada-laporan="false"
      @berhasil="eksporBerhasil"
    />
  </div>
</template>
