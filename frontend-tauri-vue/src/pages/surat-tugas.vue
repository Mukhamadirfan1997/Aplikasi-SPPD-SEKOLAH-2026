<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import { useRoute } from 'vue-router'
import DialogEkspor from '@/components/DialogEkspor.vue'
import PilihPegawaiTugas from '@/components/PilihPegawaiTugas.vue'
import http from '@/services/api'
import { bukaUrl } from '@/utils/tauri'

const hariIni = new Date().toISOString().slice(0, 10)
const route = useRoute()

const daftar = ref([])
const daftarPegawai = ref([])
const daftarTujuan = ref([])
const meta = reactive({ current_page: 1, last_page: 1, total: 0 })
const cari = ref('')
const halaman = ref(1)
const sedangMuat = ref(false)
const pesanError = ref('')
const pesanBerhasil = ref('')

const formTampil = ref(false)
const suratDipilih = ref(null)
const sedangMenyimpan = ref(false)
const kesalahanForm = ref({})
const kembalikanKeDraf = ref(false)

const detailTampil = ref(false)
const detail = ref(null)

const eksporTampil = ref(false)
const eksporSurat = ref(null)

const form = reactive({
  nomor_surat_tugas: '',
  tanggal_surat: hariIni,
  maksud: '',
  hari: '',
  tanggal_pelaksanaan: hariIni,
  tanggal_selesai: '',
  jam: '',
  tembusan: '',
  status: 'draf',
})

const tujuanForm = ref([])
const pegawaiDipilih = ref([])

const pilihanStatus = [
  { title: 'Draf', value: 'draf' },
  { title: 'Final', value: 'final' },
]

const namaBulan = [
  'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
  'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
]
const namaHari = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu']

function keTanggal(iso) {
  if (!iso) return null
  const [tahun, bulan, hari] = iso.split('-').map(Number)
  return new Date(tahun, bulan - 1, hari)
}

function labelTanggal(iso) {
  const tanggal = keTanggal(iso)
  return tanggal ? `${tanggal.getDate()} ${namaBulan[tanggal.getMonth()]} ${tanggal.getFullYear()}` : '-'
}

const pratinjauTanggal = computed(() => {
  const mulai = form.tanggal_pelaksanaan
  const selesai = form.tanggal_selesai && form.tanggal_selesai !== mulai ? form.tanggal_selesai : null
  if (!mulai) return 'Isi tanggal pelaksanaan terlebih dahulu.'
  if (!selesai) return labelTanggal(mulai)
  return `${labelTanggal(mulai)} s/d ${labelTanggal(selesai)}`
})

const pratinjauHari = computed(() => {
  const mulai = keTanggal(form.tanggal_pelaksanaan)
  const selesai = keTanggal(form.tanggal_selesai) || mulai
  if (!mulai) return '-'
  if (selesai <= mulai) return namaHari[mulai.getDay()]
  return `${namaHari[mulai.getDay()]} s/d ${namaHari[selesai.getDay()]}`
})

async function muatDaftar() {
  sedangMuat.value = true
  pesanError.value = ''
  try {
    const respon = await http.get('/surat-tugas', { params: { q: cari.value, page: halaman.value } })
    daftar.value = respon.data.data
    meta.current_page = respon.data.meta.current_page
    meta.last_page = respon.data.meta.last_page
    meta.total = respon.data.meta.total
  } catch (gagal) {
    pesanError.value = gagal.pesan || 'Gagal memuat surat tugas.'
  } finally {
    sedangMuat.value = false
  }
}

async function muatPegawai() {
  try {
    const respon = await http.get('/pegawai', { params: { page: 1 } })
    // Backend mengembalikan paginasi; ambil semua halaman agar daftar pilihan lengkap.
    const semua = [...respon.data.data]
    for (let halamanBerikut = 2; halamanBerikut <= respon.data.meta.last_page; halamanBerikut++) {
      const lanjutan = await http.get('/pegawai', { params: { page: halamanBerikut } })
      semua.push(...lanjutan.data.data)
    }
    // Semua pegawai ditampilkan agar surat lama dengan pegawai nonaktif tetap bisa diubah.
    daftarPegawai.value = semua
  } catch (gagal) {
    pesanError.value = gagal.pesan || 'Gagal memuat daftar pegawai.'
  }
}

async function muatTujuan() {
  try {
    const respon = await http.get('/tujuan', { params: { page: 1 } })
    const semua = [...respon.data.data]
    for (let halamanBerikut = 2; halamanBerikut <= respon.data.meta.last_page; halamanBerikut++) {
      const lanjutan = await http.get('/tujuan', { params: { page: halamanBerikut } })
      semua.push(...lanjutan.data.data)
    }
    daftarTujuan.value = semua
  } catch (gagal) {
    pesanError.value = gagal.pesan || 'Gagal memuat daftar tempat tujuan.'
  }
}

function tujuanKosong() {
  return {
    id: null,
    tujuan_id: null,
    nama_tempat: '',
    pejabat_nama: '',
    pejabat_nip: '',
    pejabat_jabatan: 'Kepala Sekolah',
    simpan_ke_master: false,
  }
}

function cariMasterTujuan(nama) {
  const kunci = String(nama || '').trim().toLowerCase()
  if (!kunci) return null
  return daftarTujuan.value.find(item => String(item.nama_tempat || '').trim().toLowerCase() === kunci) || null
}

function pilihMasterTujuan(baris, nama) {
  const master = cariMasterTujuan(nama)
  baris.tujuan_id = master?.id ?? null
  if (master) {
    baris.pejabat_nama = master.pejabat_nama || ''
    baris.pejabat_nip = master.pejabat_nip || ''
    baris.pejabat_jabatan = master.pejabat_jabatan || 'Kepala Sekolah'
  }
}

function tambahTujuan() {
  tujuanForm.value.push(tujuanKosong())
}

function hapusTujuan(indeks) {
  tujuanForm.value.splice(indeks, 1)
  if (!tujuanForm.value.length) tambahTujuan()
}

function pindahTujuan(indeks, arah) {
  const baru = indeks + arah
  if (baru < 0 || baru >= tujuanForm.value.length) return
  const salinan = [...tujuanForm.value]
  const sementara = salinan[indeks]
  salinan[indeks] = salinan[baru]
  salinan[baru] = sementara
  tujuanForm.value = salinan
}

function isiForm(data) {
  Object.keys(form).forEach((kunci) => {
    form[kunci] = data?.[kunci] ?? (['tanggal_surat', 'tanggal_pelaksanaan'].includes(kunci) ? hariIni : '')
  })
  form.status = data?.status || 'draf'
  tujuanForm.value = (data?.tujuan || []).map(item => ({
    id: item.id,
    tujuan_id: item.tujuan_id,
    nama_tempat: item.nama_tempat || '',
    pejabat_nama: item.pejabat_nama || '',
    pejabat_nip: item.pejabat_nip || '',
    pejabat_jabatan: item.pejabat_jabatan || 'Kepala Sekolah',
    simpan_ke_master: false,
  }))
  if (!tujuanForm.value.length) tambahTujuan()

  pegawaiDipilih.value = (data?.pegawai || []).map(pegawai => {
    const indeks = tujuanForm.value.findIndex(t => t.id && Number(t.id) === Number(pegawai.surat_tugas_tujuan_id))
    return {
      id: pegawai.id,
      tugas: pegawai.tugas || pegawai.jabatan || '',
      tujuan_urutan: indeks >= 0 ? indeks + 1 : null,
      surat_tugas_tujuan_id: pegawai.surat_tugas_tujuan_id || null,
    }
  })
}

function buatBaru() {
  suratDipilih.value = null
  isiForm(null)
  kesalahanForm.value = {}
  kembalikanKeDraf.value = false
  formTampil.value = true
}

async function ubah(surat) {
  pesanError.value = ''
  try {
    // Daftar hanya memuat ringkasan; ambil detail agar tugas per pegawai tidak hilang saat disimpan.
    const respon = await http.get(`/surat-tugas/${surat.id}`)
    const detailData = respon.data.data
    suratDipilih.value = { ...surat, status: detailData.status }
    isiForm(detailData)
    kesalahanForm.value = {}
    kembalikanKeDraf.value = detailData.status === 'final'
    formTampil.value = true
  } catch (gagal) {
    pesanError.value = gagal.pesan || 'Gagal memuat detail surat tugas.'
  }
}

async function simpan() {
  sedangMenyimpan.value = true
  pesanError.value = ''
  kesalahanForm.value = {}

  const data = {
    ...form,
    tujuan: tujuanForm.value.map((item, indeks) => ({
      id: item.id,
      tujuan_id: item.tujuan_id,
      nama_tempat: item.nama_tempat,
      pejabat_nama: item.pejabat_nama || '',
      pejabat_nip: item.pejabat_nip || '',
      pejabat_jabatan: item.pejabat_jabatan || '',
      simpan_ke_master: Boolean(item.simpan_ke_master),
      urutan: indeks + 1,
    })),
    pegawai: pegawaiDipilih.value.map(item => {
      const indeks = tujuanForm.value.findIndex(
        t => t.id && Number(t.id) === Number(item.surat_tugas_tujuan_id),
      )
      return {
        id: item.id,
        tugas: item.tugas || '',
        surat_tugas_tujuan_id: item.surat_tugas_tujuan_id || null,
        tujuan_urutan: indeks >= 0 ? indeks + 1 : item.tujuan_urutan || null,
      }
    }),
  }

  if (suratDipilih.value?.id && suratDipilih.value.status === 'final') {
    data.kembalikan_ke_draf = kembalikanKeDraf.value
  }

  try {
    if (suratDipilih.value?.id) {
      const respon = await http.put(`/surat-tugas/${suratDipilih.value.id}`, data)
      pesanBerhasil.value = 'Surat tugas berhasil diperbarui.'
      if ((respon.data.peringatan || []).includes('SPPD/Laporan ikut berubah.')) {
        pesanBerhasil.value += ' SPPD/Laporan ikut berubah.'
      }
      if (respon.data.info?.sppd_tanpa_pegawai?.length) {
        pesanError.value = 'Ada SPPD yang tidak lagi memiliki pegawai. Silakan periksa dan hapus bila tidak diperlukan.'
      }
    } else {
      await http.post('/surat-tugas', data)
      pesanBerhasil.value = 'Surat tugas berhasil dibuat.'
    }
    formTampil.value = false
    await muatDaftar()
  } catch (gagal) {
    kesalahanForm.value = gagal.kesalahan || {}
    pesanError.value = gagal.pesan || 'Gagal menyimpan surat tugas.'
  } finally {
    sedangMenyimpan.value = false
  }
}

async function buatSppd(surat, perbarui = false) {
  pesanError.value = ''
  const sudahAda = (surat.jumlah_sppd || 0) > 0

  if (sudahAda && !perbarui && !window.confirm('SPPD untuk surat tugas ini sudah ada. Perbarui datanya?')) {
    return
  }

  try {
    const respon = await http.post(`/surat-tugas/${surat.id}/buat-sppd`, { perbarui: perbarui || sudahAda })
    const ringkasan = respon.data.data
    pesanBerhasil.value = `${respon.data.pesan} ${ringkasan.dibuat} dibuat, ${ringkasan.diperbarui} diperbarui`
      + ` (${ringkasan.jumlah_sppd ?? 1} SPPD untuk ${ringkasan.jumlah_pegawai} pegawai).`
    await muatDaftar()
  } catch (gagal) {
    if (gagal.status === 409 && !perbarui && window.confirm('SPPD sudah ada. Perbarui datanya sekarang?')) {
      return buatSppd(surat, true)
    }
    pesanError.value = gagal.pesan || 'Gagal membuat SPPD.'
  }
}

async function cetakSurat(surat, dokumen = '') {
  pesanError.value = ''
  try {
    const respon = await http.get(`/surat-tugas/${surat.id}/cetak`, { params: { ...(dokumen ? { dokumen } : {}), langsung: 1 } })
    await bukaUrl(respon.data.data.url_pratinjau)
  } catch (gagal) {
    pesanError.value = gagal.pesan || 'Gagal menyiapkan pratinjau cetak.'
  }
}

function bukaEkspor(surat) {
  pesanError.value = ''
  eksporSurat.value = surat
  eksporTampil.value = true
}

function eksporBerhasil(pesan) {
  pesanBerhasil.value = pesan
}

async function lihat(surat) {
  pesanError.value = ''
  try {
    const respon = await http.get(`/surat-tugas/${surat.id}`)
    detail.value = respon.data.data
    detailTampil.value = true
  } catch (gagal) {
    pesanError.value = gagal.pesan || 'Gagal memuat detail surat tugas.'
  }
}

async function hapus(surat) {
  if (!window.confirm(`Hapus surat tugas ${surat.nomor_surat_tugas} beserta dokumen terkait?`)) return
  try {
    await http.delete(`/surat-tugas/${surat.id}`)
    pesanBerhasil.value = 'Surat tugas berhasil dihapus.'
    await muatDaftar()
  } catch (gagal) {
    pesanError.value = gagal.pesan || 'Gagal menghapus surat tugas.'
  }
}

function cariUlang() {
  halaman.value = 1
  muatDaftar()
}

function pindahHalaman(langkah) {
  const baru = halaman.value + langkah
  if (baru < 1 || baru > meta.last_page) return
  halaman.value = baru
  muatDaftar()
}

function pesanField(kunci) {
  return kesalahanForm.value[kunci]?.[0] || ''
}

function namaTujuanBaris(item) {
  if (!item) return '-'
  const baris = (detail.value?.tujuan || []).find(
    t => Number(t.id) === Number(item.surat_tugas_tujuan_id),
  )
  return baris?.nama_tempat || item.tempat_tujuan || '-'
}

onMounted(async () => {
  await Promise.all([muatDaftar(), muatPegawai(), muatTujuan()])

  // Tautan "Ubah di Surat Tugas" dari form SPPD membuka surat yang dimaksud.
  const idTautan = route.query.ubah
  if (idTautan) {
    try {
      const respon = await http.get(`/surat-tugas/${idTautan}`)
      suratDipilih.value = { id: respon.data.data.id, status: respon.data.data.status }
      isiForm(respon.data.data)
      kembalikanKeDraf.value = respon.data.data.status === 'final'
      formTampil.value = true
    } catch (gagal) {
      pesanError.value = gagal.pesan || 'Gagal memuat surat tugas yang dimaksud.'
    }
  }
})
</script>

<template>
  <div>
    <!-- Judul halaman -->
    <div class="d-flex flex-wrap align-start justify-space-between gap-3 mb-5">
      <div>
        <h1 class="text-h5 font-weight-bold">
          Surat Tugas
        </h1>
        <p class="text-body-2 text-medium-emphasis mb-0">
          Total {{ meta.total }} surat tugas.
        </p>
      </div>

      <VBtn
        color="primary"
        @click="buatBaru"
      >
        <VIcon
          icon="bx-plus"
          class="me-1"
        />
        Buat Surat Tugas
      </VBtn>
    </div>

    <!-- Notifikasi -->
    <VAlert
      v-if="pesanBerhasil"
      type="success"
      variant="tonal"
      prepend-icon="bx-check-circle"
      class="mb-4"
    >
      {{ pesanBerhasil }}
    </VAlert>
    <VAlert
      v-if="pesanError"
      type="error"
      variant="tonal"
      prepend-icon="bx-error-circle"
      class="mb-4"
    >
      {{ pesanError }}
    </VAlert>

    <!-- Daftar surat tugas -->
    <VCard class="mb-5">
      <VCardText>
        <VRow>
          <VCol
            cols="12"
            sm="6"
          >
            <VTextField
              v-model="cari"
              label="Cari nomor atau maksud kegiatan..."
              prepend-inner-icon="bx-search"
              clearable
              hide-details
              @keyup.enter="cariUlang"
            />
          </VCol>
          <VCol
            cols="12"
            sm="6"
            class="d-flex align-end"
          >
            <VBtn
              variant="tonal"
              @click="cariUlang"
            >
              <VIcon
                icon="bx-search"
                class="me-1"
              />
              Cari
            </VBtn>
          </VCol>
        </VRow>

        <!-- Tabel: layar sedang ke atas -->
        <div class="overflow-x-auto d-none d-md-block mt-4">
          <VTable
            density="compact"
            class="tabel-surat"
          >
            <thead>
              <tr>
                <th class="text-caption text-medium-emphasis text-uppercase">
                  Nomor
                </th>
                <th class="text-caption text-medium-emphasis text-uppercase">
                  Maksud
                </th>
                <th class="text-caption text-medium-emphasis text-uppercase">
                  Tanggal pelaksanaan
                </th>
                <th class="text-caption text-medium-emphasis text-uppercase">
                  Pegawai
                </th>
                <th class="text-caption text-medium-emphasis text-uppercase">
                  Status
                </th>
                <th class="text-caption text-medium-emphasis text-uppercase text-end">
                  Aksi
                </th>
              </tr>
            </thead>
            <tbody>
              <tr v-if="sedangMuat">
                <td
                  colspan="6"
                  class="text-center text-medium-emphasis py-6"
                >
                  Memuat data...
                </td>
              </tr>
              <tr v-else-if="!daftar.length">
                <td
                  colspan="6"
                  class="text-center text-medium-emphasis py-6"
                >
                  Belum ada surat tugas.
                </td>
              </tr>
              <tr
                v-for="surat in daftar"
                v-else
                :key="surat.id"
              >
                <td class="font-weight-medium">
                  {{ surat.nomor_surat_tugas }}
                </td>
                <td>{{ surat.maksud }}</td>
                <td>{{ surat.tanggal_pelaksanaan_teks }}</td>
                <td>{{ surat.jumlah_pegawai ?? surat.pegawai?.length ?? '-' }}</td>
                <td>
                  <VChip
                    :color="surat.status === 'final' ? 'success' : 'warning'"
                    variant="tonal"
                    size="x-small"
                  >
                    {{ surat.status === 'final' ? 'Final' : 'Draf' }}
                  </VChip>
                </td>
                <td>
                  <div class="d-flex flex-wrap justify-end gap-1">
                    <VBtn
                      size="small"
                      variant="text"
                      color="primary"
                      @click="lihat(surat)"
                    >
                      <VIcon
                        icon="bx-show"
                        size="16"
                        class="me-1"
                      />
                      Lihat
                    </VBtn>
                    <VBtn
                      size="small"
                      variant="text"
                      color="primary"
                      @click="ubah(surat)"
                    >
                      <VIcon
                        icon="bx-edit"
                        size="16"
                        class="me-1"
                      />
                      Ubah
                    </VBtn>
                    <VBtn
                      size="small"
                      variant="text"
                      color="error"
                      @click="hapus(surat)"
                    >
                      <VIcon
                        icon="bx-trash"
                        size="16"
                        class="me-1"
                      />
                      Hapus
                    </VBtn>
                    <VBtn
                      size="small"
                      variant="text"
                      color="primary"
                      class="font-weight-bold"
                      @click="buatSppd(surat)"
                    >
                      <VIcon
                        icon="bx-trip"
                        size="16"
                        class="me-1"
                      />
                      {{ surat.jumlah_sppd ? 'Perbarui SPPD' : 'Buat SPPD' }}
                    </VBtn>
                    <VBtn
                      size="small"
                      variant="text"
                      color="primary"
                      :to="{ name: 'laporan', query: { surat: surat.id } }"
                    >
                      <VIcon
                        icon="bx-detail"
                        size="16"
                        class="me-1"
                      />
                      {{ surat.jumlah_laporan ? 'Ubah Laporan' : 'Laporan' }}
                    </VBtn>
                    <VBtn
                      size="small"
                      variant="text"
                      color="primary"
                      class="font-weight-bold"
                      @click="cetakSurat(surat)"
                    >
                      <VIcon
                        icon="bx-printer"
                        size="16"
                        class="me-1"
                      />
                      Cetak
                    </VBtn>
                    <VBtn
                      size="small"
                      variant="text"
                      color="primary"
                      class="font-weight-bold"
                      @click="bukaEkspor(surat)"
                    >
                      <VIcon
                        icon="bx-download"
                        size="16"
                        class="me-1"
                      />
                      Ekspor
                    </VBtn>
                  </div>
                </td>
              </tr>
            </tbody>
          </VTable>
        </div>

        <!-- Kartu: layar kecil (hp) -->
        <div class="d-md-none mt-4">
          <p
            v-if="sedangMuat"
            class="text-body-2 text-medium-emphasis text-center py-6"
          >
            Memuat data...
          </p>
          <p
            v-else-if="!daftar.length"
            class="text-body-2 text-medium-emphasis text-center py-6"
          >
            Belum ada surat tugas.
          </p>

          <VCard
            v-for="surat in daftar"
            v-else
            :key="surat.id"
            variant="outlined"
            class="mb-3"
          >
            <VCardText>
              <div class="d-flex align-start justify-space-between gap-2">
                <p class="text-subtitle-2 font-weight-bold mb-0">
                  {{ surat.nomor_surat_tugas }}
                </p>
                <VChip
                  :color="surat.status === 'final' ? 'success' : 'warning'"
                  variant="tonal"
                  size="x-small"
                >
                  {{ surat.status === 'final' ? 'Final' : 'Draf' }}
                </VChip>
              </div>

              <p class="text-body-2 mt-2 mb-3">
                {{ surat.maksud }}
              </p>

              <div class="text-caption text-medium-emphasis mb-1">
                <span class="font-weight-medium">Tanggal:</span>
                {{ surat.tanggal_pelaksanaan_teks }}
              </div>
              <div class="text-caption text-medium-emphasis mb-3">
                <span class="font-weight-medium">Pegawai:</span>
                {{ surat.jumlah_pegawai ?? surat.pegawai?.length ?? '-' }} orang
              </div>

              <VRow>
                <VCol cols="6">
                  <VBtn
                    block
                    size="small"
                    variant="tonal"
                    @click="lihat(surat)"
                  >
                    Lihat
                  </VBtn>
                </VCol>
                <VCol cols="6">
                  <VBtn
                    block
                    size="small"
                    variant="tonal"
                    @click="ubah(surat)"
                  >
                    Ubah
                  </VBtn>
                </VCol>
                <VCol cols="6">
                  <VBtn
                    block
                    size="small"
                    variant="tonal"
                    @click="cetakSurat(surat)"
                  >
                    Cetak
                  </VBtn>
                </VCol>
                <VCol cols="6">
                  <VBtn
                    block
                    size="small"
                    variant="tonal"
                    @click="bukaEkspor(surat)"
                  >
                    Ekspor
                  </VBtn>
                </VCol>
                <VCol cols="6">
                  <VBtn
                    block
                    size="small"
                    variant="tonal"
                    :to="{ name: 'laporan', query: { surat: surat.id } }"
                  >
                    {{ surat.jumlah_laporan ? 'Ubah Laporan' : 'Laporan' }}
                  </VBtn>
                </VCol>
                <VCol cols="12">
                  <VBtn
                    block
                    size="small"
                    color="primary"
                    @click="buatSppd(surat)"
                  >
                    {{ surat.jumlah_sppd ? 'Perbarui SPPD' : 'Buat SPPD' }}
                  </VBtn>
                </VCol>
                <VCol cols="12">
                  <VBtn
                    block
                    size="small"
                    variant="tonal"
                    color="error"
                    @click="hapus(surat)"
                  >
                    Hapus
                  </VBtn>
                </VCol>
              </VRow>
            </VCardText>
          </VCard>
        </div>

        <!-- Paginasi -->
        <div class="d-flex flex-wrap align-center justify-space-between gap-2 mt-4">
          <span class="text-body-2 text-medium-emphasis">
            Halaman {{ meta.current_page }} dari {{ meta.last_page }}
          </span>
          <div class="d-flex gap-2">
            <VBtn
              size="small"
              variant="tonal"
              :disabled="meta.current_page <= 1"
              @click="pindahHalaman(-1)"
            >
              <VIcon
                icon="bx-chevron-left"
                class="me-1"
              />
              Sebelumnya
            </VBtn>
            <VBtn
              size="small"
              variant="tonal"
              :disabled="meta.current_page >= meta.last_page"
              @click="pindahHalaman(1)"
            >
              Berikutnya
              <VIcon
                icon="bx-chevron-right"
                class="ms-1"
              />
            </VBtn>
          </div>
        </div>
      </VCardText>
    </VCard>

    <!-- Dialog formulir surat tugas -->
    <VDialog
      v-model="formTampil"
      max-width="1000"
      scrollable
    >
      <VCard>
        <VCardTitle class="d-flex align-center">
          <VIcon
            icon="bx-file"
            class="me-2"
          />
          {{ suratDipilih?.id ? 'Ubah Surat Tugas' : 'Buat Surat Tugas' }}
        </VCardTitle>

        <VDivider />

        <VCardText>
          <VAlert
            v-if="pesanError"
            type="error"
            variant="tonal"
            density="compact"
            prepend-icon="bx-error-circle"
            class="mb-4"
          >
            {{ pesanError }}
          </VAlert>

          <VRow>
            <VCol
              cols="12"
              sm="6"
            >
              <VTextField
                v-model="form.nomor_surat_tugas"
                label="Nomor surat tugas *"
                :error-messages="pesanField('nomor_surat_tugas')"
              />
            </VCol>
            <VCol
              cols="12"
              sm="6"
            >
              <VTextField
                v-model="form.tanggal_surat"
                label="Tanggal surat *"
                type="date"
                :error-messages="pesanField('tanggal_surat')"
              />
            </VCol>
            <VCol cols="12">
              <VTextField
                v-model="form.maksud"
                label="Maksud kegiatan *"
                :error-messages="pesanField('maksud')"
              />
            </VCol>
            <VCol
              cols="12"
              sm="6"
            >
              <VTextField
                v-model="form.tanggal_pelaksanaan"
                label="Tanggal mulai *"
                type="date"
                :error-messages="pesanField('tanggal_pelaksanaan')"
              />
            </VCol>
            <VCol
              cols="12"
              sm="6"
            >
              <VTextField
                v-model="form.tanggal_selesai"
                label="Tanggal selesai"
                hint="Kosongkan untuk 1 hari."
                persistent-hint
                type="date"
                :error-messages="pesanField('tanggal_selesai')"
              />
            </VCol>
            <VCol
              cols="12"
              sm="6"
            >
              <VTextField
                v-model="form.jam"
                label="Jam"
                placeholder="09.00 s/d selesai"
              />
            </VCol>
            <VCol
              cols="12"
              sm="6"
            >
              <VSelect
                v-model="form.status"
                label="Status"
                :items="pilihanStatus"
              />
            </VCol>
            <VCol cols="12">
              <VTextarea
                v-model="form.tembusan"
                label="Tembusan"
                rows="2"
              />
            </VCol>
          </VRow>

          <div class="mt-5">
            <div class="d-flex flex-wrap align-center justify-space-between gap-2 mb-2">
              <h2 class="text-subtitle-2 font-weight-semibold mb-0">
                Tempat tujuan <span class="text-error">*</span>
              </h2>
              <VBtn
                size="small"
                variant="tonal"
                prepend-icon="bx-plus"
                @click="tambahTujuan"
              >
                Tambah Tujuan
              </VBtn>
            </div>

            <div
              v-for="(tujuan, indeks) in tujuanForm"
              :key="indeks"
              class="border rounded pa-3 mb-3"
            >
              <div class="d-flex align-center justify-space-between gap-2 mb-2">
                <span class="text-caption text-medium-emphasis">Tujuan {{ indeks + 1 }}</span>
                <div class="d-flex align-center">
                  <VBtn
                    size="x-small"
                    variant="text"
                    :disabled="indeks === 0"
                    @click="pindahTujuan(indeks, -1)"
                  >
                    <VIcon icon="bx-up-arrow-alt" size="18" />
                  </VBtn>
                  <VBtn
                    size="x-small"
                    variant="text"
                    :disabled="indeks === tujuanForm.length - 1"
                    @click="pindahTujuan(indeks, 1)"
                  >
                    <VIcon icon="bx-down-arrow-alt" size="18" />
                  </VBtn>
                  <VBtn
                    size="x-small"
                    variant="text"
                    color="error"
                    :disabled="tujuanForm.length === 1"
                    @click="hapusTujuan(indeks)"
                  >
                    Hapus
                  </VBtn>
                </div>
              </div>

              <VRow>
                <VCol cols="12" sm="6">
                  <VAutocomplete
                    v-model="tujuan.nama_tempat"
                    :items="daftarTujuan"
                    item-title="nama_tempat"
                    item-value="nama_tempat"
                    label="Nama tempat tujuan *"
                    placeholder="Pilih dari daftar atau ketik bebas"
                    :error-messages="pesanField(`tujuan.${indeks}.nama_tempat`)"
                    @update:model-value="nilai => pilihMasterTujuan(tujuan, nilai)"
                  />
                </VCol>
                <VCol cols="12" sm="6" class="d-flex align-center">
                  <VCheckbox
                    v-if="!tujuan.tujuan_id"
                    v-model="tujuan.simpan_ke_master"
                    label="Simpan ke daftar Tempat Tujuan"
                    density="compact"
                    hide-details
                  />
                  <span
                    v-else
                    class="text-caption text-medium-emphasis"
                  >
                    Terhubung ke master Tempat Tujuan.
                  </span>
                </VCol>
                <VCol cols="12" sm="4">
                  <VTextField
                    v-model="tujuan.pejabat_nama"
                    label="Nama pejabat tujuan"
                    hint="Untuk tanda tangan 'Tiba di' pada SPPD."
                    persistent-hint
                  />
                </VCol>
                <VCol cols="12" sm="4">
                  <VTextField
                    v-model="tujuan.pejabat_nip"
                    label="NIP pejabat tujuan"
                  />
                </VCol>
                <VCol cols="12" sm="4">
                  <VTextField
                    v-model="tujuan.pejabat_jabatan"
                    label="Jabatan pejabat tujuan"
                    placeholder="Kepala Sekolah"
                  />
                </VCol>
              </VRow>
            </div>
            <p
              v-if="pesanField('tujuan')"
              class="text-caption text-error mt-1 mb-0"
            >
              {{ pesanField('tujuan') }}
            </p>
          </div>

          <VAlert
            color="info"
            variant="tonal"
            density="compact"
            prepend-icon="bx-info-circle"
            class="mt-4"
          >
            <div class="text-body-2">
              <div>
                <strong>Pratinjau tanggal:</strong> {{ pratinjauTanggal }}
              </div>
              <div>
                <strong>Hari:</strong> {{ pratinjauHari }}
                <span class="text-caption">(dihitung otomatis oleh aplikasi)</span>
              </div>
            </div>
          </VAlert>

          <div class="mt-5">
            <h2 class="text-subtitle-2 font-weight-semibold mb-2">
              Pegawai yang ditugaskan <span class="text-error">*</span>
            </h2>
            <PilihPegawaiTugas
              v-model="pegawaiDipilih"
              :pegawai-tersedia="daftarPegawai"
              :tujuan="tujuanForm"
            />
            <VAlert
              color="primary"
              variant="text"
              density="compact"
              prepend-icon="bx-info-circle"
              class="mt-2 text-caption"
            >
              Pilih tempat tujuan setiap pegawai. Pegawai dengan tujuan yang sama akan digabung dalam satu SPPD.
            </VAlert>
            <p
              v-if="pesanField('pegawai')"
              class="text-caption text-error mt-1 mb-0"
            >
              {{ pesanField('pegawai') }}
            </p>
          </div>

          <VAlert
            v-if="suratDipilih?.status === 'final'"
            color="warning"
            variant="tonal"
            density="compact"
            class="mt-4"
          >
            <VCheckbox
              v-model="kembalikanKeDraf"
              label="Kembalikan ke draf untuk mengubah surat yang sudah final."
              density="compact"
              color="warning"
              hide-details
            />
          </VAlert>
        </VCardText>

        <VDivider />

        <VCardActions>
          <VSpacer />
          <VBtn
            variant="tonal"
            @click="formTampil = false"
          >
            Batal
          </VBtn>
          <VBtn
            color="primary"
            :loading="sedangMenyimpan"
            :disabled="sedangMenyimpan"
            @click="simpan"
          >
            {{ sedangMenyimpan ? 'Menyimpan...' : 'Simpan' }}
          </VBtn>
        </VCardActions>
      </VCard>
    </VDialog>

    <!-- Dialog detail surat tugas -->
    <VDialog
      v-model="detailTampil"
      max-width="800"
      scrollable
    >
      <VCard v-if="detail">
        <VCardTitle class="d-flex align-center">
          <VIcon
            icon="bx-file-blank"
            class="me-2"
          />
          Detail Surat Tugas
        </VCardTitle>

        <VDivider />

        <VCardText>
          <VRow>
            <VCol
              cols="12"
              sm="6"
            >
              <p class="text-caption text-medium-emphasis mb-1">
                Nomor
              </p>
              <p class="text-body-2 font-weight-medium mb-0">
                {{ detail.nomor_surat_tugas }}
              </p>
            </VCol>
            <VCol
              cols="12"
              sm="6"
            >
              <p class="text-caption text-medium-emphasis mb-1">
                Status
              </p>
              <VChip
                :color="detail.status === 'final' ? 'success' : 'warning'"
                variant="tonal"
                size="x-small"
              >
                {{ detail.status === 'final' ? 'Final' : 'Draf' }}
              </VChip>
            </VCol>
            <VCol cols="12">
              <p class="text-caption text-medium-emphasis mb-1">
                Maksud
              </p>
              <p class="text-body-2 mb-0">
                {{ detail.maksud }}
              </p>
            </VCol>
            <VCol cols="12">
              <p class="text-caption text-medium-emphasis mb-1">
                Tanggal pelaksanaan
              </p>
              <p class="text-body-2 mb-0">
                {{ detail.tanggal_pelaksanaan_teks }}
              </p>
            </VCol>
            <VCol
              cols="12"
              sm="6"
            >
              <p class="text-caption text-medium-emphasis mb-1">
                Hari
              </p>
              <p class="text-body-2 mb-0">
                {{ detail.hari }}
              </p>
            </VCol>
            <VCol
              cols="12"
              sm="6"
            >
              <p class="text-caption text-medium-emphasis mb-1">
                Jam
              </p>
              <p class="text-body-2 mb-0">
                {{ detail.jam || '-' }}
              </p>
            </VCol>
            <VCol cols="12">
              <p class="text-caption text-medium-emphasis mb-1">
                Tempat tujuan
              </p>
              <p class="text-body-2 mb-0">
                {{ (detail.tujuan || []).map(item => item.nama_tempat).filter(Boolean).join(', ') || '-' }}
              </p>
            </VCol>
          </VRow>

          <h2 class="text-subtitle-2 font-weight-semibold mt-5 mb-2">
            Daftar pegawai dan tugas
          </h2>
          <div class="overflow-x-auto">
            <VTable
              density="compact"
              class="tabel-detail"
            >
              <thead>
                <tr>
                  <th class="text-caption text-medium-emphasis text-uppercase">
                    Nama
                  </th>
                  <th class="text-caption text-medium-emphasis text-uppercase">
                    NIP
                  </th>
                  <th class="text-caption text-medium-emphasis text-uppercase">
                    Tugas
                  </th>
                  <th class="text-caption text-medium-emphasis text-uppercase">
                    Tempat tujuan
                  </th>
                </tr>
              </thead>
              <tbody>
                <tr
                  v-for="pegawai in detail.pegawai"
                  :key="pegawai.id"
                >
                  <td>{{ pegawai.nama }}</td>
                  <td>{{ pegawai.nip || '-' }}</td>
                  <td>{{ pegawai.tugas || '-' }}</td>
                  <td>{{ namaTujuanBaris(pegawai) }}</td>
                </tr>
              </tbody>
            </VTable>
          </div>
        </VCardText>

        <VDivider />

        <VCardActions>
          <VSpacer />
          <VBtn
            variant="tonal"
            @click="buatSppd(detail)"
          >
            <VIcon
              icon="bx-trip"
              class="me-1"
            />
            Buat / Perbarui SPPD
          </VBtn>
          <VBtn
            color="primary"
            @click="cetakSurat(detail)"
          >
            <VIcon
              icon="bx-printer"
              class="me-1"
            />
            Cetak
          </VBtn>
          <VBtn
            color="primary"
            variant="tonal"
            @click="bukaEkspor(detail)"
          >
            <VIcon
              icon="bx-download"
              class="me-1"
            />
            Ekspor
          </VBtn>
          <VBtn
            variant="text"
            @click="detailTampil = false"
          >
            Tutup
          </VBtn>
        </VCardActions>
      </VCard>
    </VDialog>

    <DialogEkspor
      v-model="eksporTampil"
      :surat-id="eksporSurat?.id"
      :nomor="eksporSurat?.nomor_surat_tugas || ''"
      :jumlah-sppd="Number(eksporSurat?.jumlah_sppd || 0)"
      :ada-laporan="Boolean(eksporSurat?.jumlah_laporan)"
      @berhasil="eksporBerhasil"
    />
  </div>
</template>

<style scoped>
.tabel-surat {
  min-width: 880px;
}

.tabel-detail {
  min-width: 480px;
}
</style>
