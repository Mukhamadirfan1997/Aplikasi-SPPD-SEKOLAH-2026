<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import DialogEkspor from '@/components/DialogEkspor.vue';
import http from '@/services/api';
import { muatSekolah, sekolah } from '@/stores/sekolah';
import { bukaUrl } from '@/utils/tauri';

const hariIni = new Date().toISOString().slice(0, 10);

const daftar = ref([]);
const daftarSurat = ref([]);
const daftarPegawai = ref([]);
const pegawaiSurat = ref([]);
const pegawaiTerpilih = ref([]);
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

const detailTampil = ref(false);
const detail = ref(null);

const eksporTampil = ref(false);
const eksporSurat = ref(null);

const form = reactive({
    surat_tugas_id: '',
    pegawai_id: '',
    nomor_sppd: '',
    lembar_ke: '',
    kode_no: '',
    alat_angkut: '',
    tempat_berangkat: '',
    tempat_tujuan: '',
    tanggal_berangkat: hariIni,
    tanggal_kembali: hariIni,
    instansi_beban: '',
    mata_anggaran: '',
    keterangan_lain: '',
    tempat_dikeluarkan: '',
    tanggal_dikeluarkan: hariIni,
    tembusan_sppd: '',
    pengikut: [],
});

const daftarTersaring = computed(() => {
    const kata = cari.value.trim().toLowerCase();
    if (!kata) return daftar.value;
    return daftar.value.filter(
        (sppd) =>
            sppd.nomor_sppd.toLowerCase().includes(kata) ||
            sppd.pegawai?.nama?.toLowerCase().includes(kata),
    );
});

const pegawaiForm = computed(() => (form.surat_tugas_id ? pegawaiSurat.value : daftarPegawai.value));

const tujuanBerbeda = computed(() => {
    const daftar = pegawaiSurat.value
        .filter((pegawai) => pegawaiTerpilih.value.includes(pegawai.id))
        .map((pegawai) => pegawai.tempat_tujuan || form.tempat_tujuan)
        .filter(Boolean);
    return new Set(daftar).size > 1;
});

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
        [daftarSurat.value, daftarPegawai.value] = await Promise.all([
            ambilSemua('/surat-tugas'),
            ambilSemua('/pegawai'),
        ]);
        await muatSekolah();
    } catch (gagal) {
        pesanError.value = gagal.pesan || 'Gagal memuat data pendukung SPPD.';
    }
}

async function pilihSurat(pertahankanPilihan = false) {
    const pilihanSebelumnya = [...pegawaiTerpilih.value];
    pegawaiSurat.value = [];
    form.pegawai_id = '';
    if (!form.surat_tugas_id) {
        pegawaiTerpilih.value = [];
        return;
    }
    try {
        const respon = await http.get(`/surat-tugas/${form.surat_tugas_id}`);
        const surat = respon.data.data;
        pegawaiSurat.value = surat.pegawai || [];

        const idsTersedia = pegawaiSurat.value.map((pegawai) => pegawai.id);
        pegawaiTerpilih.value = pertahankanPilihan
            ? pilihanSebelumnya.filter((id) => idsTersedia.includes(id))
            : idsTersedia;

        form.pegawai_id = pegawaiTerpilih.value[0] || '';
        if (!form.nomor_sppd) form.nomor_sppd = surat.nomor_surat_tugas;
        if (!form.tempat_tujuan) form.tempat_tujuan = surat.tempat || '';
        if (!form.tanggal_berangkat) form.tanggal_berangkat = surat.tanggal_pelaksanaan;
        if (!form.tanggal_kembali) form.tanggal_kembali = surat.tanggal_selesai || surat.tanggal_pelaksanaan;
    } catch (gagal) {
        pesanError.value = gagal.pesan || 'Gagal memuat pegawai pada surat tugas.';
    }
}

function togglePegawai(id) {
    pegawaiTerpilih.value = pegawaiTerpilih.value.includes(id)
        ? pegawaiTerpilih.value.filter((item) => item !== id)
        : [...pegawaiTerpilih.value, id];
    form.pegawai_id = pegawaiTerpilih.value[0] || '';
}

function isiForm(data) {
    const sumber = data || {};
    Object.keys(form).forEach((kunci) => {
        if (kunci === 'pengikut') return;
        form[kunci] = sumber[kunci] ?? (kunci.endsWith('_id') ? '' : kunci.startsWith('tanggal_') ? hariIni : '');
    });
    form.pengikut = (sumber.pengikut || []).map((item) => ({
        nama: item.nama || '',
        umur: item.umur ?? null,
        hubungan_keterangan: item.hubungan_keterangan || '',
    }));

    const bersama = sumber.pegawai_bersama || [];
    pegawaiTerpilih.value = bersama.length ? bersama.map((pegawai) => pegawai.id) : sumber.pegawai_id ? [sumber.pegawai_id] : [];
    form.pegawai_id = pegawaiTerpilih.value[0] || '';
}

async function buatBaru() {
    sppdDipilih.value = null;
    isiForm(null);
    form.tempat_berangkat = sekolah.data?.nama_sekolah || '';
    form.tempat_dikeluarkan = sekolah.data?.tempat_dikeluarkan || '';
    form.alat_angkut = 'Sepeda Motor';
    form.instansi_beban = sekolah.data?.nama_sekolah || '';
    form.mata_anggaran = 'BOSP';
    kesalahanForm.value = {};
    formTampil.value = true;
    if (daftarSurat.value.length) {
        form.surat_tugas_id = daftarSurat.value[0].id;
        await pilihSurat(false);
    }
}

async function ubah(sppd) {
    pesanError.value = '';
    try {
        const respon = await http.get(`/sppd/${sppd.id}`);
        sppdDipilih.value = sppd;
        isiForm(respon.data.data);
        pegawaiSurat.value = [];
        kesalahanForm.value = {};
        formTampil.value = true;
        if (form.surat_tugas_id) await pilihSurat(true);
    } catch (gagal) {
        pesanError.value = gagal.pesan || 'Gagal memuat detail SPPD.';
    }
}

function payload() {
    return {
        surat_tugas_id: form.surat_tugas_id,
        pegawai_id: pegawaiTerpilih.value[0] || form.pegawai_id,
        pegawai: pegawaiTerpilih.value.map((id) => ({ id })),
        nomor_sppd: form.nomor_sppd,
        lembar_ke: form.lembar_ke,
        kode_no: form.kode_no,
        alat_angkut: form.alat_angkut,
        tempat_berangkat: form.tempat_berangkat,
        tempat_tujuan: form.tempat_tujuan,
        tanggal_berangkat: form.tanggal_berangkat,
        tanggal_kembali: form.tanggal_kembali,
        instansi_beban: form.instansi_beban,
        mata_anggaran: form.mata_anggaran,
        keterangan_lain: form.keterangan_lain,
        tempat_dikeluarkan: form.tempat_dikeluarkan,
        tanggal_dikeluarkan: form.tanggal_dikeluarkan,
        tembusan_sppd: form.tembusan_sppd,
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
            pesanBerhasil.value = 'SPPD berhasil diperbarui. Lama perjalanan dihitung ulang.';
        } else {
            await http.post('/sppd', payload());
            pesanBerhasil.value = 'SPPD berhasil ditambahkan.';
        }
        formTampil.value = false;
        await muatDaftar();
    } catch (gagal) {
        if (gagal.status === 409) {
            pesanError.value = 'Pegawai ini sudah memiliki SPPD untuk surat tugas tersebut.';
        } else {
            kesalahanForm.value = gagal.kesalahan || {};
            pesanError.value = gagal.pesan || 'Gagal menyimpan SPPD.';
        }
    } finally {
        sedangMenyimpan.value = false;
    }
}

async function hitungUlang(sppd) {
    pesanError.value = '';
    try {
        // Endpoint update menghitung ulang lama perjalanan dari tanggal berangkat dan kembali.
        const detailRespon = await http.get(`/sppd/${sppd.id}`);
        const data = detailRespon.data.data;
        const respon = await http.put(`/sppd/${data.id}`, {
            surat_tugas_id: data.surat_tugas_id,
            pegawai_id: data.pegawai_id,
            pegawai: (data.pegawai_bersama?.length ? data.pegawai_bersama : data.pegawai ? [data.pegawai] : []).map((pegawai) => ({ id: pegawai.id })),
            nomor_sppd: data.nomor_sppd,
            lembar_ke: data.lembar_ke,
            kode_no: data.kode_no,
            alat_angkut: data.alat_angkut,
            tempat_berangkat: data.tempat_berangkat,
            tempat_tujuan: data.tempat_tujuan,
            tanggal_berangkat: data.tanggal_berangkat,
            tanggal_kembali: data.tanggal_kembali,
            instansi_beban: data.instansi_beban,
            mata_anggaran: data.mata_anggaran,
            keterangan_lain: data.keterangan_lain,
            tempat_dikeluarkan: data.tempat_dikeluarkan,
            tanggal_dikeluarkan: data.tanggal_dikeluarkan,
            tembusan_sppd: data.tembusan_sppd,
            pengikut: (data.pengikut || []).map((item) => ({
                nama: item.nama,
                umur: item.umur,
                hubungan_keterangan: item.hubungan_keterangan,
            })),
        });
        pesanBerhasil.value = `Lama perjalanan: ${respon.data.data.lama_perjalanan_teks}.`;
        await muatDaftar();
    } catch (gagal) {
        pesanError.value = gagal.pesan || 'Gagal menghitung ulang lama perjalanan.';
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
    if (!window.confirm(`Hapus SPPD ${sppd.nomor_sppd} milik ${sppd.pegawai?.nama || 'pegawai'}?`)) return;
    try {
        await http.delete(`/sppd/${sppd.id}`);
        pesanBerhasil.value = 'SPPD berhasil dihapus.';
        await muatDaftar();
    } catch (gagal) {
        pesanError.value = gagal.pesan || 'Gagal menghapus SPPD.';
    }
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

// Ubah pesan validasi menjadi bentuk array yang dibutuhkan komponen Vuetify.
function pesanValidasi(kunci) {
    const pesan = pesanField(kunci);
    return pesan ? [pesan] : [];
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
          <VBtn
            color="primary"
            prepend-icon="bx-plus"
            @click="buatBaru"
          >
            Tambah SPPD
          </VBtn>
        </div>
      </VCol>

      <VCol cols="12">
        <VAlert
          v-if="pesanBerhasil"
          type="success"
          variant="tonal"
          class="mb-4"
        >
          {{ pesanBerhasil }}
        </VAlert>
        <VAlert
          v-if="pesanError"
          type="error"
          variant="tonal"
          class="mb-4"
        >
          {{ pesanError }}
        </VAlert>
      </VCol>

      <VCol cols="12">
        <VCard>
          <VCardText>
            <VRow>
              <VCol
                cols="12"
                sm="6"
                md="4"
              >
                <VTextField
                  v-model="cari"
                  label="Cari nomor SPPD atau pegawai"
                  placeholder="Cari nomor SPPD atau pegawai..."
                  clearable
                  @keyup.enter="cariUlang"
                />
              </VCol>
              <VCol
                cols="12"
                sm="6"
                md="4"
              >
                <VSelect
                  v-model="filterSurat"
                  :items="[{ id: '', nomor_surat_tugas: 'Semua surat tugas' }, ...daftarSurat]"
                  item-title="nomor_surat_tugas"
                  item-value="id"
                  label="Surat tugas"
                  @update:model-value="cariUlang"
                />
              </VCol>
              <VCol
                cols="12"
                sm="6"
                md="4"
                class="d-flex align-end"
              >
                <VBtn
                  variant="tonal"
                  @click="cariUlang"
                >
                  Terapkan
                </VBtn>
              </VCol>
            </VRow>

            <!-- Tabel: layar sedang ke atas -->
            <div class="overflow-x-auto d-none d-md-block mt-4">
              <VTable
                density="compact"
                class="text-body-2"
                style="min-width: 960px;"
              >
                <thead>
                  <tr>
                    <th class="text-left">Nomor SPPD</th>
                    <th class="text-left">Pegawai</th>
                    <th class="text-left">Surat Tugas</th>
                    <th class="text-left">Perjalanan</th>
                    <th class="text-left">Lama</th>
                    <th class="text-left">Pengikut</th>
                    <th class="text-right">Aksi</th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-if="sedangMuat">
                    <td
                      colspan="7"
                      class="text-center pa-4"
                    >
                      Memuat data...
                    </td>
                  </tr>
                  <tr v-else-if="!daftarTersaring.length">
                    <td
                      colspan="7"
                      class="text-center pa-4"
                    >
                      Belum ada SPPD. Buat dari halaman Surat Tugas atau tambah manual.
                    </td>
                  </tr>
                  <template v-else>
                    <tr
                      v-for="sppd in daftarTersaring"
                      :key="sppd.id"
                    >
                      <td class="font-weight-medium">{{ sppd.nomor_sppd }}</td>
                      <td>
                        {{
                            sppd.pegawai_bersama?.length
                                ? sppd.pegawai_bersama.map((pegawai) => pegawai.nama).join(', ')
                                : sppd.pegawai?.nama || '-'
                        }}
                      </td>
                      <td>{{ sppd.surat_tugas?.nomor_surat_tugas || '-' }}</td>
                      <td class="text-caption">{{ sppd.tanggal_berangkat }} s/d {{ sppd.tanggal_kembali }}</td>
                      <td>{{ sppd.lama_perjalanan_hari }} hari</td>
                      <td>{{ sppd.jumlah_pengikut ?? sppd.pengikut?.length ?? 0 }}</td>
                      <td>
                        <div class="d-flex flex-wrap justify-end ga-1">
                          <VBtn
                            variant="text"
                            size="small"
                            color="primary"
                            @click="lihat(sppd)"
                          >
                            Lihat
                          </VBtn>
                          <VBtn
                            variant="text"
                            size="small"
                            color="primary"
                            @click="ubah(sppd)"
                          >
                            Ubah
                          </VBtn>
                          <VBtn
                            variant="text"
                            size="small"
                            color="primary"
                            @click="hitungUlang(sppd)"
                          >
                            Hitung ulang
                          </VBtn>
                          <VBtn
                            variant="text"
                            size="small"
                            color="primary"
                            class="font-weight-bold"
                            @click="cetakSppd(sppd)"
                          >
                            Cetak
                          </VBtn>
                          <VBtn
                            variant="text"
                            size="small"
                            color="primary"
                            class="font-weight-bold"
                            @click="bukaEkspor(sppd)"
                          >
                            Ekspor
                          </VBtn>
                          <VBtn
                            variant="text"
                            size="small"
                            color="error"
                            @click="hapus(sppd)"
                          >
                            Hapus
                          </VBtn>
                        </div>
                      </td>
                    </tr>
                  </template>
                </tbody>
              </VTable>
            </div>

            <!-- Kartu: layar kecil (hp) -->
            <div class="d-md-none mt-4">
              <p
                v-if="sedangMuat"
                class="text-center text-body-2 text-medium-emphasis pa-4"
              >
                Memuat data...
              </p>
              <p
                v-else-if="!daftarTersaring.length"
                class="text-center text-body-2 text-medium-emphasis pa-4"
              >
                Belum ada SPPD. Buat dari halaman Surat Tugas atau tambah manual.
              </p>
              <template v-else>
                <VCard
                  v-for="sppd in daftarTersaring"
                  :key="sppd.id"
                  variant="outlined"
                  class="mb-3"
                >
                  <VCardText>
                    <div class="d-flex align-start justify-space-between gap-2">
                      <span class="font-weight-semibold">{{ sppd.nomor_sppd }}</span>
                      <VChip
                        size="small"
                        color="primary"
                        variant="tonal"
                      >
                        {{ sppd.lama_perjalanan_hari }} hari
                      </VChip>
                    </div>
                    <p class="text-body-2 mt-1 mb-2">
                      {{
                          sppd.pegawai_bersama?.length
                              ? sppd.pegawai_bersama.map((pegawai) => pegawai.nama).join(', ')
                              : sppd.pegawai?.nama || '-'
                      }}
                    </p>
                    <div class="text-caption text-medium-emphasis">
                      <div class="d-flex gap-2">
                        <span class="text-medium-emphasis" style="min-width: 80px;">Surat</span>
                        <span>{{ sppd.surat_tugas?.nomor_surat_tugas || '-' }}</span>
                      </div>
                      <div class="d-flex gap-2">
                        <span class="text-medium-emphasis" style="min-width: 80px;">Perjalanan</span>
                        <span>{{ sppd.tanggal_berangkat }} s/d {{ sppd.tanggal_kembali }}</span>
                      </div>
                      <div class="d-flex gap-2">
                        <span class="text-medium-emphasis" style="min-width: 80px;">Pengikut</span>
                        <span>{{ sppd.jumlah_pengikut ?? sppd.pengikut?.length ?? 0 }} orang</span>
                      </div>
                    </div>
                    <VRow class="mt-2">
                      <VCol cols="6">
                        <VBtn
                          block
                          size="small"
                          variant="tonal"
                          @click="lihat(sppd)"
                        >
                          Lihat
                        </VBtn>
                      </VCol>
                      <VCol cols="6">
                        <VBtn
                          block
                          size="small"
                          variant="tonal"
                          @click="ubah(sppd)"
                        >
                          Ubah
                        </VBtn>
                      </VCol>
                      <VCol cols="6">
                        <VBtn
                          block
                          size="small"
                          color="primary"
                          @click="cetakSppd(sppd)"
                        >
                          Cetak
                        </VBtn>
                      </VCol>
                      <VCol cols="6">
                        <VBtn
                          block
                          size="small"
                          variant="tonal"
                          @click="bukaEkspor(sppd)"
                        >
                          Ekspor
                        </VBtn>
                      </VCol>
                      <VCol cols="6">
                        <VBtn
                          block
                          size="small"
                          variant="tonal"
                          @click="hitungUlang(sppd)"
                        >
                          Hitung ulang
                        </VBtn>
                      </VCol>
                      <VCol cols="12">
                        <VBtn
                          block
                          size="small"
                          variant="tonal"
                          color="error"
                          @click="hapus(sppd)"
                        >
                          Hapus
                        </VBtn>
                      </VCol>
                    </VRow>
                  </VCardText>
                </VCard>
              </template>
            </div>

            <div class="d-flex flex-wrap align-center justify-space-between gap-2 mt-4 text-body-2 text-medium-emphasis">
              <span>Halaman {{ meta.current_page }} dari {{ meta.last_page }}</span>
              <div class="d-flex gap-2">
                <VBtn
                  size="small"
                  variant="tonal"
                  :disabled="meta.current_page <= 1"
                  @click="pindahHalaman(-1)"
                >
                  Sebelumnya
                </VBtn>
                <VBtn
                  size="small"
                  variant="tonal"
                  :disabled="meta.current_page >= meta.last_page"
                  @click="pindahHalaman(1)"
                >
                  Berikutnya
                </VBtn>
              </div>
            </div>
          </VCardText>
        </VCard>
      </VCol>
    </VRow>

    <VDialog
      v-model="formTampil"
      max-width="1000"
      scrollable
    >
      <VCard>
        <VCardItem>
          <VCardTitle>{{ sppdDipilih?.id ? 'Ubah SPPD' : 'Tambah SPPD' }}</VCardTitle>
        </VCardItem>
        <VDivider />
        <VCardText>
          <VAlert
            v-if="pesanError"
            type="error"
            variant="tonal"
            class="mb-4"
          >
            {{ pesanError }}
          </VAlert>

          <VRow>
            <VCol
              cols="12"
              sm="6"
            >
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
            <VCol cols="12">
              <span class="text-subtitle-2 font-weight-medium">
                Pegawai dalam SPPD *
                <span class="text-caption text-medium-emphasis font-weight-regular">({{ pegawaiTerpilih.length }} dipilih)</span>
              </span>
              <div
                class="border rounded pa-2 mt-2"
                style="max-height: 160px; overflow-y: auto;"
              >
                <VCheckbox
                  v-for="pegawai in pegawaiForm"
                  :key="pegawai.id"
                  :model-value="pegawaiTerpilih.includes(pegawai.id)"
                  density="compact"
                  hide-details
                  @update:model-value="togglePegawai(pegawai.id)"
                >
                  <template #label>
                    <span class="text-body-2">{{ pegawai.nama }}</span>
                    <span
                      v-if="pegawai.tempat_tujuan"
                      class="text-caption text-medium-emphasis"
                    >
                      → {{ pegawai.tempat_tujuan }}
                    </span>
                  </template>
                </VCheckbox>
                <p
                  v-if="!pegawaiForm.length"
                  class="text-body-2 text-center text-medium-emphasis py-2"
                >
                  Pilih surat tugas terlebih dahulu.
                </p>
              </div>
              <p class="text-caption text-medium-emphasis mt-1">
                Kolektif berlaku untuk pegawai dengan tempat/tujuan yang sama. Jika berbeda, buat SPPD terpisah (1 pegawai per SPPD).
              </p>
              <p
                v-if="pesanField('pegawai')"
                class="text-caption text-error"
              >
                {{ pesanField('pegawai') }}
              </p>
              <p
                v-if="pesanField('pegawai_id')"
                class="text-caption text-error"
              >
                {{ pesanField('pegawai_id') }}
              </p>
              <VAlert
                v-if="tujuanBerbeda"
                type="warning"
                variant="tonal"
                density="compact"
                class="mt-2 text-caption"
              >
                Pegawai yang dipilih memiliki tempat/tujuan berbeda. Saat dibuat dari Surat Tugas, sistem akan memecahnya menjadi beberapa SPPD. Untuk manual, pilih satu pegawai per SPPD.
              </VAlert>
            </VCol>
            <VCol
              cols="12"
              sm="6"
            >
              <VTextField
                v-model="form.nomor_sppd"
                label="Nomor SPPD *"
                :error-messages="pesanValidasi('nomor_sppd')"
              />
            </VCol>
            <VCol
              cols="12"
              sm="6"
            >
              <VTextField
                v-model="form.lembar_ke"
                label="Lembar ke"
              />
            </VCol>
            <VCol
              cols="12"
              sm="6"
            >
              <VTextField
                v-model="form.kode_no"
                label="Kode nomor"
              />
            </VCol>
            <VCol
              cols="12"
              sm="6"
            >
              <VTextField
                v-model="form.alat_angkut"
                label="Alat angkut"
              />
            </VCol>
            <VCol
              cols="12"
              sm="6"
            >
              <VTextField
                v-model="form.instansi_beban"
                label="Instansi beban"
              />
            </VCol>
            <VCol
              cols="12"
              sm="6"
            >
              <VTextField
                v-model="form.tempat_berangkat"
                label="Tempat berangkat *"
                :error-messages="pesanValidasi('tempat_berangkat')"
              />
            </VCol>
            <VCol
              cols="12"
              sm="6"
            >
              <VTextField
                v-model="form.tempat_tujuan"
                label="Tempat tujuan *"
                :error-messages="pesanValidasi('tempat_tujuan')"
              />
            </VCol>
            <VCol
              cols="12"
              sm="6"
            >
              <VTextField
                v-model="form.tanggal_berangkat"
                type="date"
                label="Tanggal berangkat *"
                :error-messages="pesanValidasi('tanggal_berangkat')"
              />
            </VCol>
            <VCol
              cols="12"
              sm="6"
            >
              <VTextField
                v-model="form.tanggal_kembali"
                type="date"
                label="Tanggal kembali *"
                :error-messages="pesanValidasi('tanggal_kembali')"
              />
            </VCol>
            <VCol
              cols="12"
              sm="6"
            >
              <VTextField
                v-model="form.mata_anggaran"
                label="Mata anggaran"
              />
            </VCol>
            <VCol
              cols="12"
              sm="6"
            >
              <VTextField
                v-model="form.tempat_dikeluarkan"
                label="Tempat dikeluarkan"
              />
            </VCol>
            <VCol
              cols="12"
              sm="6"
            >
              <VTextField
                v-model="form.tanggal_dikeluarkan"
                type="date"
                label="Tanggal dikeluarkan"
              />
            </VCol>
            <VCol cols="12">
              <VTextarea
                v-model="form.keterangan_lain"
                label="Keterangan lain"
                rows="2"
              />
            </VCol>
            <VCol cols="12">
              <VTextarea
                v-model="form.tembusan_sppd"
                label="Tembusan SPPD"
                rows="2"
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
            <VRow
              v-for="(pengikut, indeks) in form.pengikut"
              :key="indeks"
              class="mt-2"
            >
              <VCol
                cols="12"
                sm="6"
                md="3"
              >
                <VTextField
                  v-model="pengikut.nama"
                  label="Nama"
                  :error-messages="pesanValidasi(`pengikut.${indeks}.nama`)"
                />
              </VCol>
              <VCol
                cols="12"
                sm="6"
                md="3"
              >
                <VTextField
                  v-model="pengikut.umur"
                  type="number"
                  min="0"
                  max="120"
                  label="Umur"
                />
              </VCol>
              <VCol
                cols="12"
                sm="6"
                md="3"
              >
                <VTextField
                  v-model="pengikut.hubungan_keterangan"
                  label="Hubungan / keterangan"
                />
              </VCol>
              <VCol
                cols="12"
                sm="6"
                md="3"
                class="d-flex align-end"
              >
                <VBtn
                  color="error"
                  variant="text"
                  size="small"
                  @click="form.pengikut.splice(indeks, 1)"
                >
                  Hapus
                </VBtn>
              </VCol>
            </VRow>
          </template>
          <p
            v-else
            class="text-body-2 text-medium-emphasis mt-2"
          >
            Tidak ada pengikut.
          </p>
        </VCardText>
        <VDivider />
        <VCardActions class="justify-end">
          <VBtn
            variant="tonal"
            @click="formTampil = false"
          >
            Batal
          </VBtn>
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

    <VDialog
      v-model="detailTampil"
      max-width="800"
      scrollable
    >
      <VCard v-if="detail">
        <VCardItem>
          <VCardTitle>Detail SPPD</VCardTitle>
        </VCardItem>
        <VDivider />
        <VCardText>
          <VRow>
            <VCol
              cols="12"
              sm="6"
            >
              <span class="text-caption text-medium-emphasis">Nomor</span>
              <p class="font-weight-medium mb-0">{{ detail.nomor_sppd }}</p>
            </VCol>
            <VCol
              cols="12"
              sm="6"
            >
              <span class="text-caption text-medium-emphasis">Pegawai</span>
              <p class="mb-0">{{ detail.pegawai?.nama || '-' }}</p>
            </VCol>
            <VCol cols="12">
              <span class="text-caption text-medium-emphasis">Surat tugas</span>
              <p class="mb-0">{{ detail.surat_tugas?.nomor_surat_tugas || '-' }}</p>
            </VCol>
            <VCol cols="12">
              <span class="text-caption text-medium-emphasis">Tujuan</span>
              <p class="mb-0">{{ detail.tempat_tujuan }}</p>
            </VCol>
            <VCol
              cols="12"
              sm="6"
            >
              <span class="text-caption text-medium-emphasis">Berangkat</span>
              <p class="mb-0">{{ detail.tanggal_berangkat }}</p>
            </VCol>
            <VCol
              cols="12"
              sm="6"
            >
              <span class="text-caption text-medium-emphasis">Kembali</span>
              <p class="mb-0">{{ detail.tanggal_kembali }}</p>
            </VCol>
            <VCol cols="12">
              <span class="text-caption text-medium-emphasis">Lama perjalanan</span>
              <p class="mb-0">{{ detail.lama_perjalanan_teks }} ({{ detail.lama_perjalanan_hari }} hari)</p>
            </VCol>
            <VCol
              cols="12"
              sm="6"
            >
              <span class="text-caption text-medium-emphasis">Alat angkut</span>
              <p class="mb-0">{{ detail.alat_angkut || '-' }}</p>
            </VCol>
            <VCol
              cols="12"
              sm="6"
            >
              <span class="text-caption text-medium-emphasis">Lembar / kode</span>
              <p class="mb-0">{{ detail.lembar_ke || '-' }} / {{ detail.kode_no || '-' }}</p>
            </VCol>
          </VRow>

          <h3 class="text-subtitle-2 font-weight-medium mt-5">Pegawai dalam SPPD</h3>
          <div class="overflow-x-auto mt-2">
            <VTable
              density="compact"
              class="text-body-2"
              style="min-width: 400px;"
            >
              <thead>
                <tr>
                  <th class="text-left">Nama</th>
                  <th class="text-left">NIP</th>
                  <th class="text-left">Jabatan</th>
                </tr>
              </thead>
              <tbody>
                <tr
                  v-for="(pegawai, indeks) in detail.pegawai_bersama"
                  :key="indeks"
                >
                  <td>{{ pegawai.nama }}</td>
                  <td>{{ pegawai.nip || '-' }}</td>
                  <td>{{ pegawai.jabatan || '-' }}</td>
                </tr>
              </tbody>
            </VTable>
          </div>

          <h3 class="text-subtitle-2 font-weight-medium mt-5">Pengikut</h3>
          <div class="overflow-x-auto mt-2">
            <VTable
              density="compact"
              class="text-body-2"
              style="min-width: 400px;"
            >
              <thead>
                <tr>
                  <th class="text-left">Nama</th>
                  <th class="text-left">Umur</th>
                  <th class="text-left">Hubungan</th>
                </tr>
              </thead>
              <tbody>
                <tr v-if="!detail.pengikut?.length">
                  <td
                    colspan="3"
                    class="text-center pa-3 text-medium-emphasis"
                  >
                    Tidak ada pengikut.
                  </td>
                </tr>
                <tr
                  v-for="(pengikut, indeks) in detail.pengikut"
                  :key="indeks"
                >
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
          <VBtn
            variant="tonal"
            @click="detailTampil = false"
          >
            Tutup
          </VBtn>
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
