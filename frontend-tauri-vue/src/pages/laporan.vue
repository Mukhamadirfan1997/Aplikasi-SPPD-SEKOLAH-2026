<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import { useRoute } from 'vue-router'
import DialogEkspor from '@/components/DialogEkspor.vue'
import http from '@/services/api'
import { muatSekolah, sekolah } from '@/stores/sekolah'
import { bukaUrl } from '@/utils/tauri'

const hariIni = new Date().toISOString().slice(0, 10)
const route = useRoute()

const daftarSurat = ref([])
const suratTerpilih = ref(null)
const idSurat = ref('')
const sedangMuat = ref(false)
const sedangMenyimpan = ref(false)
const pesanError = ref('')
const pesanBerhasil = ref('')
const kesalahan = ref({})
const eksporTampil = ref(false)

const form = reactive({
  dasar_surat: '',
  maksud_tujuan: '',
  waktu_pelaksanaan: '',
  daerah_tujuan: '',
  hadir_dalam_pertemuan: '',
  petunjuk_arahan: '',
  masalah_temuan: '',
  saran_tindakan: '',
  lain_lain: '',
  tanggal_laporan: hariIni,
})

// Empat kolom pertama diturunkan dari Surat Tugas; form menyimpan override saja.
const turunan = ref({})
const kunciTurunan = ['dasar_surat', 'maksud_tujuan', 'waktu_pelaksanaan', 'daerah_tujuan']
const pakaiOverride = reactive({
  dasar_surat: false,
  maksud_tujuan: false,
  waktu_pelaksanaan: false,
  daerah_tujuan: false,
})

const bagian = [
  { nomor: 'VI', kunci: 'hadir_dalam_pertemuan', label: 'HADIR DALAM PERTEMUAN' },
  { nomor: 'VII', kunci: 'petunjuk_arahan', label: 'PETUNJUK / ARAH YANG DIBERIKAN' },
  { nomor: 'VIII', kunci: 'masalah_temuan', label: 'MASALAH TEMUAN' },
  { nomor: 'IX', kunci: 'saran_tindakan', label: 'SARAN TINDAKAN' },
  { nomor: 'X', kunci: 'lain_lain', label: 'LAIN-LAIN' },
]

const labelTurunan = {
  dasar_surat: ['I', 'DASAR SURAT DARI'],
  maksud_tujuan: ['II', 'MAKSUD DAN TUJUAN'],
  waktu_pelaksanaan: ['III', 'WAKTU PELAKSANAAN'],
  daerah_tujuan: ['V', 'DAERAH TUJUAN / INSTANSI YANG DIKUNJUNGI'],
}

const namaBulan = [
  'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
  'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
]

// Pilihan surat tugas untuk daftar turun bawah.
const pilihanSurat = computed(() => daftarSurat.value.map((surat) => ({
  id: surat.id,
  teks: `${surat.nomor_surat_tugas} — ${surat.maksud}${surat.jumlah_laporan ? ' (laporan ada)' : ''}`,
})))

function labelTanggal(iso) {
  if (!iso) return '-'
  const [tahun, bulan, hari] = iso.split('-').map(Number)
  return `${hari} ${namaBulan[bulan - 1]} ${tahun}`
}

function isiForm(data) {
  const nilaiOverride = data?.nilai_override || {}
  const penanda = data?.override || {}

  turunan.value = data?.turunan || {}
  kunciTurunan.forEach((kunci) => {
    pakaiOverride[kunci] = Boolean(penanda[kunci])
    form[kunci] = pakaiOverride[kunci] ? (nilaiOverride[kunci] ?? data?.[kunci] ?? '') : ''
  })

  form.hadir_dalam_pertemuan = data?.hadir_dalam_pertemuan || ''
  form.petunjuk_arahan = data?.petunjuk_arahan || ''
  form.masalah_temuan = data?.masalah_temuan || ''
  form.saran_tindakan = data?.saran_tindakan || ''
  form.lain_lain = data?.lain_lain || ''
  form.tanggal_laporan = data?.tanggal_laporan || hariIni
}

function isiOtomatis(surat) {
  kunciTurunan.forEach((kunci) => {
    pakaiOverride[kunci] = false
    form[kunci] = ''
  })
  form.tanggal_laporan = hariIni
  if (surat) {
    form.tanggal_laporan = hariIni
  }
}

function ubahOverride(kunci, aktif) {
  pakaiOverride[kunci] = aktif
  if (!aktif) form[kunci] = ''
}

async function muatDaftarSurat() {
  try {
    const awal = await http.get('/surat-tugas', { params: { page: 1 } })
    const semua = [...awal.data.data]
    for (let halaman = 2; halaman <= awal.data.meta.last_page; halaman++) {
      const lanjutan = await http.get('/surat-tugas', { params: { page: halaman } })
      semua.push(...lanjutan.data.data)
    }
    daftarSurat.value = semua
  } catch (gagal) {
    pesanError.value = gagal.pesan || 'Gagal memuat daftar surat tugas.'
  }
}

async function pilihSurat() {
  suratTerpilih.value = null
  pesanBerhasil.value = ''
  pesanError.value = ''
  kesalahan.value = {}
  if (!idSurat.value) return

  sedangMuat.value = true
  try {
    const [responSurat, responLaporan] = await Promise.all([
      http.get(`/surat-tugas/${idSurat.value}`),
      http.get(`/surat-tugas/${idSurat.value}/laporan`),
    ])
    suratTerpilih.value = responSurat.data.data
    if (responLaporan.data.data) {
      isiForm(responLaporan.data.data)
    } else {
      turunan.value = responLaporan.data.turunan || {}
      isiOtomatis(suratTerpilih.value)
    }
  } catch (gagal) {
    pesanError.value = gagal.pesan || 'Gagal memuat laporan surat tugas.'
  } finally {
    sedangMuat.value = false
  }
}

async function simpan() {
  sedangMenyimpan.value = true
  pesanError.value = ''
  pesanBerhasil.value = ''
  kesalahan.value = {}
  try {
    const data = { ...form }
    kunciTurunan.forEach((kunci) => {
      if (!pakaiOverride[kunci]) data[kunci] = null
    })
    const respon = await http.put(`/surat-tugas/${idSurat.value}/laporan`, data)
    isiForm(respon.data.data)
    pesanBerhasil.value = respon.data.pesan
    await muatDaftarSurat()
  } catch (gagal) {
    kesalahan.value = gagal.kesalahan || {}
    pesanError.value = gagal.pesan || 'Gagal menyimpan laporan.'
  } finally {
    sedangMenyimpan.value = false
  }
}

function pesanField(kunci) {
  return kesalahan.value[kunci]?.[0] || ''
}

function eksporBerhasil(pesan) {
  pesanBerhasil.value = pesan
}

async function cetakLaporan() {
  pesanError.value = ''
  try {
    const respon = await http.get(`/surat-tugas/${idSurat.value}/cetak`, { params: { dokumen: 'laporan', langsung: 1 } })
    await bukaUrl(respon.data.data.url_pratinjau)
  } catch (gagal) {
    pesanError.value = gagal.pesan || 'Gagal menyiapkan pratinjau cetak.'
  }
}

onMounted(async () => {
  await Promise.all([muatDaftarSurat(), muatSekolah()])
  if (route.query.surat) {
    idSurat.value = Number(route.query.surat)
    await pilihSurat()
  }
})
</script>

<template>
  <div>
    <!-- Judul halaman -->
    <div class="mb-5">
      <h1 class="text-h5 font-weight-bold">Laporan Perjalanan Dinas</h1>
      <p class="text-body-2 text-medium-emphasis mb-0">
        Satu laporan untuk setiap surat tugas, sesuai acuan format sekolah.
      </p>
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

    <!-- Pilih surat tugas -->
    <VCard class="mb-5">
      <VCardText>
        <VRow>
          <VCol
            cols="12"
            sm="6"
          >
            <VSelect
              v-model="idSurat"
              :items="pilihanSurat"
              item-title="teks"
              item-value="id"
              label="Pilih surat tugas"
              @update:model-value="pilihSurat"
            />
          </VCol>
        </VRow>
      </VCardText>
    </VCard>

    <p
      v-if="sedangMuat"
      class="text-body-2 text-medium-emphasis"
    >
      <VIcon
        icon="bx-loader-circle"
        class="me-1"
      />
      Memuat laporan...
    </p>

    <div v-if="suratTerpilih">
      <!-- Bagian IV: pegawai diambil otomatis dari surat tugas -->
      <VCard class="mb-5">
        <VCardText>
          <h2 class="text-base font-weight-bold">IV NAMA PETUGAS</h2>
          <p class="text-caption text-medium-emphasis mt-1 mb-3">
            Diambil otomatis dari pegawai yang ditugaskan pada surat tugas ini.
          </p>
          <ol class="ps-6 mb-0">
            <li
              v-for="pegawai in suratTerpilih.pegawai"
              :key="pegawai.id"
              class="text-body-2 mb-1"
            >
              {{ pegawai.nama }}
              <span class="text-medium-emphasis">· NIP {{ pegawai.nip || '-' }}</span>
            </li>
          </ol>
        </VCardText>
      </VCard>

      <!-- Isi laporan -->
      <VCard>
        <VCardText>
          <VForm @submit.prevent="simpan">
            <div class="text-subtitle-2 font-weight-medium mb-2 mt-4">
              Terisi otomatis dari Surat Tugas (butir I–III dan V)
            </div>
            <VRow>
              <VCol
                v-for="kunci in kunciTurunan"
                :key="kunci"
                cols="12"
              >
                <div class="border rounded pa-3">
                  <div class="d-flex flex-wrap align-center justify-space-between gap-2">
                    <div class="text-caption font-weight-medium">
                      {{ labelTurunan[kunci][0] }} {{ labelTurunan[kunci][1] }}
                    </div>
                    <VCheckbox
                      :model-value="pakaiOverride[kunci]"
                      label="Isi sendiri"
                      density="compact"
                      hide-details
                      @update:model-value="nilai => ubahOverride(kunci, nilai)"
                    />
                    <VBtn
                      v-if="pakaiOverride[kunci]"
                      size="x-small"
                      variant="text"
                      color="primary"
                      prepend-icon="bx-reset"
                      @click="ubahOverride(kunci, false)"
                    >
                      Pakai lagi isian otomatis
                    </VBtn>
                  </div>
                  <div class="text-body-2 bg-grey-lighten-4 rounded pa-2 mt-2">
                    {{ turunan[kunci] || '-' }}
                  </div>
                  <VTextarea
                    v-if="pakaiOverride[kunci]"
                    v-model="form[kunci]"
                    :label="`Isian Anda: ${labelTurunan[kunci][1]}`"
                    :error-messages="pesanField(kunci)"
                    rows="2"
                    class="mt-2"
                  />
                </div>
              </VCol>

              <VCol
                v-for="item in bagian"
                :key="item.kunci"
                cols="12"
              >
                <VTextarea
                  v-model="form[item.kunci]"
                  :label="`${item.nomor} ${item.label}`"
                  :error-messages="pesanField(item.kunci)"
                  rows="2"
                />
              </VCol>

              <VCol
                cols="12"
                sm="6"
              >
                <VTextField
                  v-model="form.tanggal_laporan"
                  label="Tanggal laporan *"
                  type="date"
                  :error-messages="pesanField('tanggal_laporan')"
                />
              </VCol>
              <VCol
                cols="12"
                sm="6"
              >
                <VTextField
                  :model-value="sekolah.data?.kota_penandatanganan || ''"
                  label="Kota penandatanganan"
                  hint="Diambil dari menu Pengaturan."
                  persistent-hint
                  readonly
                />
              </VCol>
            </VRow>

            <div class="d-flex flex-wrap justify-end gap-2 mt-4">
              <VBtn
                variant="tonal"
                type="button"
                :disabled="!idSurat"
                @click="cetakLaporan"
              >
                Cetak Laporan
              </VBtn>
              <VBtn
                variant="tonal"
                type="button"
                color="primary"
                :disabled="!idSurat"
                @click="eksporTampil = true"
              >
                Ekspor Laporan
              </VBtn>
              <VBtn
                type="submit"
                :loading="sedangMenyimpan"
                :disabled="sedangMenyimpan"
              >
                Simpan Laporan
              </VBtn>
            </div>
          </VForm>
        </VCardText>
      </VCard>
    </div>

    <DialogEkspor
      v-model="eksporTampil"
      :surat-id="idSurat"
      :nomor="suratTerpilih?.nomor_surat_tugas || ''"
      :pilihan-awal="['laporan']"
      :jumlah-sppd="0"
      :ada-laporan="true"
      @berhasil="eksporBerhasil"
    />
  </div>
</template>
