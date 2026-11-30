<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import AksiBaris from '@/components/AksiBaris.vue'
import FormPegawai from '@/components/FormPegawai.vue'
import http, { unduhBerkas } from '@/services/api'

const daftar = ref([])
const meta = reactive({ current_page: 1, last_page: 1, total: 0 })
const cari = ref('')
const halaman = ref(1)
const sedangMuat = ref(false)
const pesanError = ref('')
const pesanBerhasil = ref('')

const formTampil = ref(false)
const pegawaiDipilih = ref(null)
const kesalahan = ref({})
const sedangMenyimpan = ref(false)

const hasilImpor = ref(null)
const sedangMengimpor = ref(false)
const inputBerkas = ref(null)

// Ambil pesan validasi pertama untuk kolom tertentu.
const pesanField = kunci => kesalahan.value[kunci]?.[0] || ''

// Ringkasan pesan validasi yang ditampilkan di dalam dialog.
const daftarPesanValidasi = computed(() =>
  Object.keys(kesalahan.value)
    .map(pesanField)
    .filter(Boolean),
)

async function muatDaftar() {
  sedangMuat.value = true
  pesanError.value = ''
  try {
    const respon = await http.get('/pegawai', {
      params: { q: cari.value, page: halaman.value },
    })
    daftar.value = respon.data.data
    meta.current_page = respon.data.meta.current_page
    meta.last_page = respon.data.meta.last_page
    meta.total = respon.data.meta.total
  } catch (gagal) {
    pesanError.value = gagal.pesan || 'Gagal memuat data pegawai.'
  } finally {
    sedangMuat.value = false
  }
}

function cariUlang() {
  halaman.value = 1
  muatDaftar()
}

function buatBaru() {
  pegawaiDipilih.value = null
  kesalahan.value = {}
  formTampil.value = true
}

function ubah(pegawai) {
  pegawaiDipilih.value = { ...pegawai }
  kesalahan.value = {}
  formTampil.value = true
}

async function simpan(data) {
  sedangMenyimpan.value = true
  kesalahan.value = {}
  pesanError.value = ''
  try {
    if (pegawaiDipilih.value?.id) {
      await http.put(`/pegawai/${pegawaiDipilih.value.id}`, data)
      pesanBerhasil.value = 'Data pegawai berhasil diperbarui.'
    } else {
      await http.post('/pegawai', data)
      pesanBerhasil.value = 'Pegawai berhasil ditambahkan.'
    }
    formTampil.value = false
    await muatDaftar()
  } catch (gagal) {
    kesalahan.value = gagal.kesalahan || {}
    pesanError.value = gagal.pesan || 'Gagal menyimpan pegawai.'
  } finally {
    sedangMenyimpan.value = false
  }
}

async function hapus(pegawai) {
  try {
    await http.delete(`/pegawai/${pegawai.id}`)
    pesanBerhasil.value = 'Pegawai berhasil dihapus.'
    await muatDaftar()
  } catch (gagal) {
    pesanError.value = gagal.pesan || 'Gagal menghapus pegawai.'
  }
}

async function ubahStatus(pegawai) {
  pesanError.value = ''
  try {
    await http.put(`/pegawai/${pegawai.id}`, { ...pegawai, aktif: !pegawai.aktif })
    pesanBerhasil.value = pegawai.aktif
      ? 'Pegawai berhasil dinonaktifkan.'
      : 'Pegawai berhasil diaktifkan.'
    await muatDaftar()
  } catch (gagal) {
    pesanError.value = gagal.pesan || 'Gagal mengubah status pegawai.'
  }
}

/* Aksi utama: Ubah. Menu: Nonaktifkan/Aktifkan, Hapus. */
function aksiUtamaPegawai() {
  return [{ kunci: 'ubah', ikon: 'bx-edit', label: 'Ubah' }]
}

function aksiMenuPegawai(pegawai) {
  return [
    {
      kunci: 'status',
      ikon: pegawai.aktif ? 'bx-toggle-left' : 'bx-toggle-right',
      label: pegawai.aktif ? 'Nonaktifkan' : 'Aktifkan',
    },
    { kunci: 'hapus', ikon: 'bx-trash', label: 'Hapus', bahaya: true },
  ]
}

function jalankanAksiPegawai(pegawai, kunci) {
  if (kunci === 'ubah') return ubah(pegawai)
  if (kunci === 'status') return ubahStatus(pegawai)
  if (kunci === 'hapus') return hapus(pegawai)
}

async function unduhTemplate(format) {
  pesanError.value = ''
  pesanBerhasil.value = ''

  try {
    const tersimpan = await unduhBerkas(`/pegawai/template?format=${format}`, `template-pegawai.${format}`)
    if (tersimpan) pesanBerhasil.value = `Template ${format.toUpperCase()} berhasil disimpan.`
  } catch (gagal) {
    pesanError.value = gagal.pesan || 'Gagal mengunduh template.'
  }
}

function pilihBerkas() {
  inputBerkas.value?.click()
}

async function impor(event) {
  const berkas = event.target.files?.[0]
  if (!berkas) return

  sedangMengimpor.value = true
  pesanError.value = ''
  hasilImpor.value = null
  const data = new FormData()
  data.append('file', berkas)

  try {
    const respon = await http.post('/pegawai/import', data)
    hasilImpor.value = respon.data.data
    pesanBerhasil.value = respon.data.pesan
    await muatDaftar()
  } catch (gagal) {
    pesanError.value = gagal.pesan || 'Gagal mengimpor pegawai.'
    if (gagal.kesalahan?.file) {
      pesanError.value = gagal.kesalahan.file[0]
    }
  } finally {
    sedangMengimpor.value = false
    event.target.value = ''
  }
}

function pindahHalaman(langkah) {
  const baru = halaman.value + langkah
  if (baru < 1 || baru > meta.last_page) return
  halaman.value = baru
  muatDaftar()
}

onMounted(muatDaftar)
</script>

<template>
  <div>
    <VRow>
      <VCol cols="12">
        <div class="d-flex flex-wrap align-center justify-space-between gap-3">
          <div>
            <h1 class="text-h5 font-weight-bold mb-1">
              Data Pegawai
            </h1>
            <p class="text-body-2 text-medium-emphasis mb-0">
              Total {{ meta.total }} pegawai terdaftar.
            </p>
          </div>
          <VBtn
            prepend-icon="bx-plus"
            @click="buatBaru"
          >
            Tambah Pegawai
          </VBtn>
        </div>
      </VCol>

      <VCol cols="12">
        <VAlert
          v-if="pesanBerhasil"
          type="success"
          variant="tonal"
          class="mb-3"
        >
          {{ pesanBerhasil }}
        </VAlert>
        <VAlert
          v-if="pesanError"
          type="error"
          variant="tonal"
          class="mb-3"
        >
          {{ pesanError }}
        </VAlert>
      </VCol>

      <VCol cols="12">
        <VCard>
          <VCardText>
            <VRow class="align-center">
              <VCol
                cols="12"
                sm="6"
              >
                <VTextField
                  v-model="cari"
                  label="Pencarian"
                  placeholder="Cari nama atau NIP..."
                  @keyup.enter="cariUlang"
                />
              </VCol>
              <VCol
                cols="12"
                sm="6"
              >
                <div class="d-flex flex-wrap align-center gap-2">
                  <VBtn
                    variant="tonal"
                    prepend-icon="bx-search"
                    @click="cariUlang"
                  >
                    Cari
                  </VBtn>
                  <VBtn
                    variant="tonal"
                    prepend-icon="bx-download"
                    @click="unduhTemplate('xlsx')"
                  >
                    Template Excel
                  </VBtn>
                  <VBtn
                    variant="tonal"
                    prepend-icon="bx-download"
                    @click="unduhTemplate('csv')"
                  >
                    Template CSV
                  </VBtn>
                  <VBtn
                    variant="tonal"
                    prepend-icon="bx-upload"
                    :disabled="sedangMengimpor"
                    @click="pilihBerkas"
                  >
                    {{ sedangMengimpor ? 'Mengimpor...' : 'Impor Pegawai' }}
                  </VBtn>
                  <input
                    ref="inputBerkas"
                    type="file"
                    accept=".xlsx,.xls,.csv"
                    class="d-none"
                    @change="impor"
                  />
                </div>
              </VCol>
            </VRow>

            <VCard
              v-if="hasilImpor"
              variant="tonal"
              class="mt-4"
            >
              <VCardText class="text-body-2">
                <div class="font-weight-semibold mb-2">
                  Hasil impor:
                </div>
                <div class="d-flex flex-wrap gap-2">
                  <VChip
                    color="success"
                    variant="tonal"
                    size="small"
                  >
                    Ditambahkan: {{ hasilImpor.ditambahkan }}
                  </VChip>
                  <VChip
                    color="info"
                    variant="tonal"
                    size="small"
                  >
                    Diperbarui: {{ hasilImpor.diperbarui }}
                  </VChip>
                  <VChip
                    color="error"
                    variant="tonal"
                    size="small"
                  >
                    Digagalkan: {{ hasilImpor.digagalkan }}
                  </VChip>
                </div>
                <div
                  v-if="hasilImpor.gagal?.length"
                  class="mt-3 text-error"
                >
                  <div class="font-weight-medium mb-1">
                    Baris yang gagal:
                  </div>
                  <ul class="mb-0 pl-5">
                    <li
                      v-for="(item, indeks) in hasilImpor.gagal"
                      :key="indeks"
                    >
                      Baris {{ item.baris }}: {{ item.alasan }}
                    </li>
                  </ul>
                </div>
              </VCardText>
            </VCard>

            <VProgressLinear
              v-if="sedangMuat"
              indeterminate
              class="mt-4"
            />

            <!-- Tabel: layar sedang ke atas -->
            <div class="d-none d-md-block overflow-x-auto mt-4">
              <VTable density="compact">
                <thead>
                  <tr>
                    <th class="text-left text-caption text-uppercase text-medium-emphasis">
                      Nama
                    </th>
                    <th class="text-left text-caption text-uppercase text-medium-emphasis">
                      NIP
                    </th>
                    <th class="text-left text-caption text-uppercase text-medium-emphasis">
                      Pangkat / Golongan
                    </th>
                    <th class="text-left text-caption text-uppercase text-medium-emphasis">
                      Jabatan
                    </th>
                    <th class="text-left text-caption text-uppercase text-medium-emphasis">
                      Status
                    </th>
                    <th class="text-right text-caption text-uppercase text-medium-emphasis">
                      Aksi
                    </th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-if="sedangMuat">
                    <td
                      colspan="6"
                      class="text-center pa-6 text-body-2 text-medium-emphasis"
                    >
                      Memuat data...
                    </td>
                  </tr>
                  <tr v-else-if="!daftar.length">
                    <td
                      colspan="6"
                      class="text-center pa-6 text-body-2 text-medium-emphasis"
                    >
                      Belum ada pegawai. Tambah manual atau impor dari Excel/CSV.
                    </td>
                  </tr>
                  <tr
                    v-for="pegawai in daftar"
                    v-else
                    :key="pegawai.id"
                  >
                    <td class="font-weight-medium">
                      {{ pegawai.nama }}
                    </td>
                    <td>{{ pegawai.nip || '-' }}</td>
                    <td>{{ pegawai.pangkat_golongan || '-' }}</td>
                    <td>{{ pegawai.jabatan || '-' }}</td>
                    <td>
                      <VChip
                        :color="pegawai.aktif ? 'success' : 'secondary'"
                        variant="tonal"
                        size="small"
                      >
                        {{ pegawai.aktif ? 'Aktif' : 'Nonaktif' }}
                      </VChip>
                    </td>
                    <td class="text-right">
                      <AksiBaris
                        :aksi-utama="aksiUtamaPegawai()"
                        :aksi-menu="aksiMenuPegawai(pegawai)"
                        :nama-data="pegawai.nama"
                        dampak-hapus="Riwayat penugasan pada surat tugas lama tetap tersimpan sebagai arsip."
                        @aksi="kunci => jalankanAksiPegawai(pegawai, kunci)"
                      />
                    </td>
                  </tr>
                </tbody>
              </VTable>
            </div>

            <!-- Kartu: layar kecil (hp) -->
            <div class="d-md-none mt-4">
              <p
                v-if="sedangMuat"
                class="text-center pa-6 text-body-2 text-medium-emphasis"
              >
                Memuat data...
              </p>
              <p
                v-else-if="!daftar.length"
                class="text-center pa-6 text-body-2 text-medium-emphasis"
              >
                Belum ada pegawai. Tambah manual atau impor dari Excel/CSV.
              </p>
              <VCard
                v-for="pegawai in daftar"
                v-else
                :key="pegawai.id"
                variant="outlined"
                class="mb-3"
              >
                <VCardText>
                  <div class="d-flex align-start justify-space-between gap-2">
                    <span class="font-weight-semibold">{{ pegawai.nama }}</span>
                    <VChip
                      :color="pegawai.aktif ? 'success' : 'secondary'"
                      variant="tonal"
                      size="small"
                    >
                      {{ pegawai.aktif ? 'Aktif' : 'Nonaktif' }}
                    </VChip>
                  </div>
                  <div class="text-caption text-medium-emphasis mt-2">
                    <div>
                      <span class="text-disabled d-inline-block" style="width: 64px">NIP</span>
                      {{ pegawai.nip || '-' }}
                    </div>
                    <div>
                      <span class="text-disabled d-inline-block" style="width: 64px">Pangkat</span>
                      {{ pegawai.pangkat_golongan || '-' }}
                    </div>
                    <div>
                      <span class="text-disabled d-inline-block" style="width: 64px">Jabatan</span>
                      {{ pegawai.jabatan || '-' }}
                    </div>
                  </div>
                  <div class="d-flex justify-end mt-3 pt-2 border-top">
                    <AksiBaris
                      :aksi-utama="aksiUtamaPegawai()"
                      :aksi-menu="aksiMenuPegawai(pegawai)"
                      :nama-data="pegawai.nama"
                      dampak-hapus="Riwayat penugasan pada surat tugas lama tetap tersimpan sebagai arsip."
                      @aksi="kunci => jalankanAksiPegawai(pegawai, kunci)"
                    />
                  </div>
                </VCardText>
              </VCard>
            </div>

            <div class="d-flex flex-wrap align-center justify-space-between gap-2 mt-4 text-body-2 text-medium-emphasis">
              <span>Halaman {{ meta.current_page }} dari {{ meta.last_page }}</span>
              <div class="d-flex gap-2">
                <VBtn
                  variant="tonal"
                  size="small"
                  :disabled="meta.current_page <= 1"
                  @click="pindahHalaman(-1)"
                >
                  Sebelumnya
                </VBtn>
                <VBtn
                  variant="tonal"
                  size="small"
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
      max-width="700"
      scrollable
    >
      <VCard>
        <VCardText class="d-flex align-center justify-space-between gap-2">
          <h2 class="text-h6 font-weight-bold">
            {{ pegawaiDipilih?.id ? 'Ubah Pegawai' : 'Tambah Pegawai' }}
          </h2>
          <VBtn
            variant="text"
            size="small"
            aria-label="Tutup"
            @click="formTampil = false"
          >
            <VIcon icon="bx-x" />
          </VBtn>
        </VCardText>
        <VCardText>
          <VAlert
            v-if="pesanError || daftarPesanValidasi.length"
            type="error"
            variant="tonal"
            class="mb-4"
          >
            <div v-if="pesanError">
              {{ pesanError }}
            </div>
            <ul
              v-if="daftarPesanValidasi.length"
              class="mb-0 pl-5"
            >
              <li
                v-for="(pesan, indeks) in daftarPesanValidasi"
                :key="indeks"
              >
                {{ pesan }}
              </li>
            </ul>
          </VAlert>

          <FormPegawai
            :pegawai="pegawaiDipilih"
            :kesalahan="kesalahan"
            @simpan="simpan"
            @batal="formTampil = false"
          />

          <template v-if="sedangMenyimpan">
            <VProgressLinear
              indeterminate
              class="mt-3"
            />
            <p class="text-caption text-medium-emphasis mb-0 mt-1">
              Menyimpan...
            </p>
          </template>
        </VCardText>
      </VCard>
    </VDialog>
  </div>
</template>
