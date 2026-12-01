<script setup>
import { onMounted, reactive, ref } from 'vue'
import { RouterLink } from 'vue-router'
import http from '@/services/api'
import { auth } from '@/stores/auth'
import { muatSekolah, sekolah } from '@/stores/sekolah'

const jumlah = reactive({ pegawai: 0, suratTugas: 0, sppd: 0 })
const sedangMuat = ref(true)
const pesanError = ref('')
const dataTerbaru = ref([])
const BATAS_DATA_TERBARU = 10

const tautanCepat = [
  {
    judul: 'Kelola Pegawai',
    keterangan: 'Tambah, ubah, dan impor data pegawai dari Excel/CSV.',
    ikon: 'bx-group',
    nama: 'pegawai',
  },
  {
    judul: 'Surat Tugas',
    keterangan: 'Buat surat untuk banyak pegawai dengan tugas masing-masing.',
    ikon: 'bx-file',
    nama: 'surat-tugas',
  },
  {
    judul: 'Laporan Perjalanan',
    keterangan: 'Tulis hasil perjalanan setelah kembali dari tugas.',
    ikon: 'bx-detail',
    nama: 'laporan',
  },
  {
    judul: 'Pengaturan',
    keterangan: 'Ubah data sekolah, akun, kata sandi, dan alamat akses.',
    ikon: 'bx-cog',
    nama: 'pengaturan',
  },
]

const statistik = [
  { judul: 'Jumlah pegawai', kunci: 'pegawai', ikon: 'bx-group', warna: 'primary' },
  { judul: 'Surat tugas', kunci: 'suratTugas', ikon: 'bx-file', warna: 'info' },
  { judul: 'SPPD', kunci: 'sppd', ikon: 'bx-trip', warna: 'success' },
]

async function muatRingkasan() {
  sedangMuat.value = true
  pesanError.value = ''
  try {
    await muatSekolah()
    const [pegawai, surat, sppd] = await Promise.all([
      http.get('/pegawai', { params: { per_page: 1 } }),
      http.get('/surat-tugas', { params: { per_page: 1 } }),
      http.get('/sppd', { params: { per_page: 1 } }),
    ])
    jumlah.pegawai = pegawai.data.meta?.total || 0
    jumlah.suratTugas = surat.data.meta?.total || 0
    jumlah.sppd = sppd.data.meta?.total || 0

    // Endpoint sudah mengurutkan terbaru; potong di sisi tampilan agar pasti maksimal 10.
    dataTerbaru.value = (surat.data.data || []).slice(0, BATAS_DATA_TERBARU)
  } catch (gagal) {
    pesanError.value = gagal.pesan || 'Gagal memuat ringkasan data.'
  } finally {
    sedangMuat.value = false
  }
}

function tanggalPendek(tanggal) {
  if (!tanggal) return '-'
  const [tahun, bulan, hari] = String(tanggal).split('-')
  return tahun && bulan && hari ? `${hari}-${bulan}-${tahun}` : String(tanggal)
}

function warnaStatus(status) {
  return status === 'final' ? 'success' : 'warning'
}

onMounted(muatRingkasan)
</script>

<template>
  <div>
    <!-- 👉 Salam pembuka -->
    <VCard
      color="primary"
      class="mb-6"
    >
      <VCardText class="pa-5 pa-sm-6">
        <p class="mb-1 teks-atas">Halo,</p>
        <h1 class="text-h5 text-sm-h4 font-weight-bold text-wrap teks-utama">
          {{ auth.pengguna?.nama || 'Pengguna' }}
        </h1>
        <p class="mt-2 mb-0 teks-pendukung">
          {{ sekolah.data?.nama_sekolah || 'Nama sekolah belum diisi. Lengkapi di menu Pengaturan.' }}
        </p>
      </VCardText>
    </VCard>

    <VAlert
      v-if="pesanError"
      type="error"
      variant="tonal"
      class="mb-6"
    >
      {{ pesanError }}
    </VAlert>

    <!-- 👉 Ringkasan data -->
    <VRow class="mb-2">
      <VCol
        v-for="item in statistik"
        :key="item.kunci"
        cols="12"
        sm="6"
        md="4"
      >
        <VCard>
          <VCardText class="d-flex align-center gap-4">
            <VAvatar
              :color="item.warna"
              variant="tonal"
              size="48"
            >
              <VIcon :icon="item.ikon" size="26" />
            </VAvatar>
            <div>
              <p class="text-caption text-medium-emphasis mb-1">{{ item.judul }}</p>
              <p class="text-h4 font-weight-bold mb-0">
                {{ sedangMuat ? '…' : jumlah[item.kunci] }}
              </p>
            </div>
          </VCardText>
        </VCard>
      </VCol>
    </VRow>

    <!-- 👉 Data terbaru: menggantikan panel Hasil Cetak Terbaru -->
    <VCard class="mb-6">
      <VCardText>
        <div class="d-flex flex-wrap align-start justify-space-between gap-3 mb-4">
          <div>
            <h2 class="text-subtitle-1 font-weight-bold">Data Terbaru</h2>
            <p class="text-body-2 text-medium-emphasis mt-1 mb-0">
              Maksimal 10 surat tugas terakhir berdasarkan tanggal surat.
            </p>
          </div>
          <RouterLink :to="{ name: 'surat-tugas' }" class="tautan-lihat">
            <VBtn
              color="primary"
              variant="tonal"
              size="small"
              append-icon="bx-right-arrow-alt"
            >
              Lihat semua
            </VBtn>
          </RouterLink>
        </div>

        <p v-if="sedangMuat" class="text-body-2 text-medium-emphasis mb-0">
          Memuat data terakhir…
        </p>
        <p v-else-if="!dataTerbaru.length" class="text-body-2 text-medium-emphasis mb-0">
          Belum ada surat tugas.
        </p>

        <!-- Tabel: layar sedang/besar -->
        <div v-if="dataTerbaru.length" class="d-none d-md-block overflow-x-auto">
          <VTable density="compact" class="tabel-terbaru">
            <thead>
              <tr>
                <th>Nomor</th>
                <th>Tanggal</th>
                <th>Maksud</th>
                <th>Status</th>
                <th class="text-center">Pegawai</th>
                <th class="text-center">SPPD</th>
                <th class="text-center">Laporan</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="surat in dataTerbaru" :key="surat.id">
                <td class="font-weight-medium">{{ surat.nomor_surat_tugas }}</td>
                <td class="text-no-wrap">{{ tanggalPendek(surat.tanggal_surat) }}</td>
                <td>{{ surat.maksud }}</td>
                <td>
                  <VChip
                    :color="warnaStatus(surat.status)"
                    variant="tonal"
                    size="small"
                    label
                  >
                    {{ surat.status === 'final' ? 'Final' : 'Draf' }}
                  </VChip>
                </td>
                <td class="text-center">{{ surat.jumlah_pegawai ?? 0 }}</td>
                <td class="text-center">{{ surat.jumlah_sppd ?? 0 }}</td>
                <td class="text-center">{{ surat.jumlah_laporan ?? 0 }}</td>
              </tr>
            </tbody>
          </VTable>
        </div>

        <!-- Kartu: layar kecil -->
        <div v-if="dataTerbaru.length" class="d-md-none">
          <VCard
            v-for="surat in dataTerbaru"
            :key="surat.id"
            variant="outlined"
            class="mb-2"
          >
            <VCardText class="pa-3">
              <div class="d-flex justify-space-between align-start gap-2">
                <div>
                  <p class="text-subtitle-2 font-weight-bold mb-1">
                    {{ surat.nomor_surat_tugas }}
                  </p>
                  <p class="text-caption text-medium-emphasis mb-0">
                    {{ tanggalPendek(surat.tanggal_surat) }}
                  </p>
                </div>
                <VChip
                  :color="warnaStatus(surat.status)"
                  variant="tonal"
                  size="small"
                  label
                >
                  {{ surat.status === 'final' ? 'Final' : 'Draf' }}
                </VChip>
              </div>
              <p class="text-body-2 mt-2 mb-2">{{ surat.maksud }}</p>
              <p class="text-caption text-medium-emphasis mb-0">
                {{ surat.jumlah_pegawai ?? 0 }} pegawai · {{ surat.jumlah_sppd ?? 0 }} SPPD ·
                {{ surat.jumlah_laporan ?? 0 }} laporan
              </p>
            </VCardText>
          </VCard>
        </div>
      </VCardText>
    </VCard>

    <!-- 👉 Aksi cepat -->
    <VRow>
      <VCol
        v-for="tautan in tautanCepat"
        :key="tautan.nama"
        cols="12"
        sm="6"
        lg="3"
      >
        <RouterLink :to="{ name: tautan.nama }" class="tautan-cepat">
          <VCard class="h-100">
            <VCardText>
              <VIcon :icon="tautan.ikon" size="28" color="primary" class="mb-3" />
              <h2 class="text-subtitle-2 font-weight-bold">{{ tautan.judul }} →</h2>
              <p class="text-caption text-medium-emphasis mt-1 mb-0">
                {{ tautan.keterangan }}
              </p>
            </VCardText>
          </VCard>
        </RouterLink>
      </VCol>
    </VRow>
  </div>
</template>

<style lang="scss" scoped>
// Teks di atas kartu berwarna primary perlu kontras putih yang eksplisit.
.teks-atas {
  color: rgba(var(--v-theme-on-primary), 0.82) !important;
  font-size: 0.875rem !important;
  line-height: 1.25rem !important;
}

.teks-utama {
  color: rgb(var(--v-theme-on-primary)) !important;
}

.teks-pendukung {
  color: rgba(var(--v-theme-on-primary), 0.94) !important;
  font-size: 0.875rem !important;
}

.tabel-terbaru {
  min-width: 760px;
}

.tautan-lihat {
  text-decoration: none;
}

.tautan-cepat {
  text-decoration: none;

  &:hover .v-card {
    background: rgba(var(--v-theme-primary), 0.04);
  }
}
</style>
