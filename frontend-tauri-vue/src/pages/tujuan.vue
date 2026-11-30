<script setup>
import { onMounted, reactive, ref } from 'vue'
import AksiBaris from '@/components/AksiBaris.vue'
import http, { unduhBerkas } from '@/services/api'

const daftar = ref([])
const meta = reactive({ current_page: 1, last_page: 1, total: 0 })
const cari = ref('')
const halaman = ref(1)
const sedangMuat = ref(false)
const pesanError = ref('')
const pesanBerhasil = ref('')

const formTampil = ref(false)
const idUbah = ref(null)
const sedangMenyimpan = ref(false)
const kesalahan = ref({})

const hasilImpor = ref(null)
const sedangMengimpor = ref(false)
const inputBerkas = ref(null)

const form = reactive({
  nama_tempat: '',
  alamat: '',
  pejabat_nama: '',
  pejabat_nip: '',
  pejabat_jabatan: 'Kepala Sekolah',
  aktif: true,
})

function pesanField(kunci) {
  return kesalahan.value[kunci]?.[0] || ''
}

async function muatDaftar() {
  sedangMuat.value = true
  pesanError.value = ''
  try {
    const respon = await http.get('/tujuan', {
      params: { q: cari.value || undefined, page: halaman.value },
    })
    daftar.value = respon.data.data
    meta.current_page = respon.data.meta.current_page
    meta.last_page = respon.data.meta.last_page
    meta.total = respon.data.meta.total
  } catch (gagal) {
    pesanError.value = gagal.pesan || 'Gagal memuat tempat tujuan.'
  } finally {
    sedangMuat.value = false
  }
}

function isiForm(data) {
  form.nama_tempat = data?.nama_tempat || ''
  form.alamat = data?.alamat || ''
  form.pejabat_nama = data?.pejabat_nama || ''
  form.pejabat_nip = data?.pejabat_nip || ''
  form.pejabat_jabatan = data?.pejabat_jabatan || 'Kepala Sekolah'
  form.aktif = data ? Boolean(data.aktif) : true
}

function bukaTambah() {
  idUbah.value = null
  isiForm(null)
  kesalahan.value = {}
  formTampil.value = true
}

function bukaUbah(item) {
  idUbah.value = item.id
  isiForm(item)
  kesalahan.value = {}
  formTampil.value = true
}

async function simpan() {
  sedangMenyimpan.value = true
  pesanError.value = ''
  kesalahan.value = {}
  try {
    if (idUbah.value) {
      await http.put(`/tujuan/${idUbah.value}`, { ...form })
      pesanBerhasil.value = 'Tempat tujuan berhasil diperbarui.'
    } else {
      await http.post('/tujuan', { ...form })
      pesanBerhasil.value = 'Tempat tujuan berhasil ditambahkan.'
    }
    formTampil.value = false
    await muatDaftar()
  } catch (gagal) {
    kesalahan.value = gagal.kesalahan || {}
    pesanError.value = gagal.pesan || 'Gagal menyimpan tempat tujuan.'
  } finally {
    sedangMenyimpan.value = false
  }
}

async function hapus(item) {
  try {
    await http.delete(`/tujuan/${item.id}`)
    pesanBerhasil.value = 'Tempat tujuan berhasil dihapus.'
    await muatDaftar()
  } catch (gagal) {
    pesanError.value = gagal.pesan || 'Gagal menghapus tempat tujuan.'
  }
}

async function ubahStatus(item) {
  pesanError.value = ''
  try {
    await http.put(`/tujuan/${item.id}`, {
      nama_tempat: item.nama_tempat,
      alamat: item.alamat || '',
      pejabat_nama: item.pejabat_nama || '',
      pejabat_nip: item.pejabat_nip || '',
      pejabat_jabatan: item.pejabat_jabatan || '',
      aktif: !item.aktif,
    })
    pesanBerhasil.value = item.aktif
      ? 'Tempat tujuan berhasil dinonaktifkan.'
      : 'Tempat tujuan berhasil diaktifkan.'
    await muatDaftar()
  } catch (gagal) {
    pesanError.value = gagal.pesan || 'Gagal mengubah status tempat tujuan.'
  }
}

/* Aksi utama: Ubah. Menu: Nonaktifkan/Aktifkan, Hapus. */
function aksiUtamaTujuan() {
  return [{ kunci: 'ubah', ikon: 'bx-edit', label: 'Ubah' }]
}

function aksiMenuTujuan(item) {
  return [
    {
      kunci: 'status',
      ikon: item.aktif ? 'bx-toggle-left' : 'bx-toggle-right',
      label: item.aktif ? 'Nonaktifkan' : 'Aktifkan',
    },
    { kunci: 'hapus', ikon: 'bx-trash', label: 'Hapus', bahaya: true },
  ]
}

function jalankanAksiTujuan(item, kunci) {
  if (kunci === 'ubah') return bukaUbah(item)
  if (kunci === 'status') return ubahStatus(item)
  if (kunci === 'hapus') return hapus(item)
}

async function unduhTemplate(format) {
  pesanError.value = ''
  pesanBerhasil.value = ''

  try {
    const tersimpan = await unduhBerkas(`/tujuan/template?format=${format}`, `template-tujuan.${format}`)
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
    const respon = await http.post('/tujuan/import', data)
    hasilImpor.value = respon.data.data
    pesanBerhasil.value = respon.data.pesan
    await muatDaftar()
  } catch (gagal) {
    pesanError.value = gagal.kesalahan?.file?.[0] || gagal.pesan || 'Gagal mengimpor tempat tujuan.'
  } finally {
    sedangMengimpor.value = false
    event.target.value = ''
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

onMounted(muatDaftar)
</script>

<template>
  <div>
    <div class="d-flex flex-wrap align-start justify-space-between gap-3 mb-5">
      <div>
        <h1 class="text-h5 font-weight-bold">
          Tempat Tujuan
        </h1>
        <p class="text-body-2 text-medium-emphasis mb-0">
          Total {{ meta.total }} tempat tujuan.
        </p>
      </div>
      <VBtn
        color="primary"
        prepend-icon="bx-plus"
        @click="bukaTambah"
      >
        Tambah Tempat Tujuan
      </VBtn>
    </div>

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

    <VCard>
      <VCardText>
        <VRow class="align-end">
          <VCol cols="12" sm="6">
            <VTextField
              v-model="cari"
              label="Cari nama tempat, alamat, atau pejabat..."
              prepend-inner-icon="bx-search"
              clearable
              hide-details
              @keyup.enter="cariUlang"
            />
          </VCol>
          <VCol cols="12" sm="6" class="d-flex flex-wrap gap-2">
            <VBtn variant="tonal" @click="cariUlang">
              Cari
            </VBtn>
            <VBtn variant="tonal" prepend-icon="bx-download" @click="unduhTemplate('xlsx')">
              Template Excel
            </VBtn>
            <VBtn variant="tonal" prepend-icon="bx-download" @click="unduhTemplate('csv')">
              Template CSV
            </VBtn>
            <VBtn
              variant="tonal"
              prepend-icon="bx-upload"
              :disabled="sedangMengimpor"
              @click="pilihBerkas"
            >
              {{ sedangMengimpor ? 'Mengimpor...' : 'Impor' }}
            </VBtn>
            <input
              ref="inputBerkas"
              type="file"
              accept=".xlsx,.xls,.csv"
              class="d-none"
              @change="impor"
            >
          </VCol>
        </VRow>

        <VCard v-if="hasilImpor" variant="tonal" class="mt-4">
          <VCardText class="text-body-2">
            <div class="font-weight-semibold mb-2">
              Hasil impor:
            </div>
            <div class="d-flex flex-wrap gap-2">
              <VChip color="success" variant="tonal" size="small">
                Ditambahkan: {{ hasilImpor.ditambahkan }}
              </VChip>
              <VChip color="info" variant="tonal" size="small">
                Diperbarui: {{ hasilImpor.diperbarui }}
              </VChip>
              <VChip color="error" variant="tonal" size="small">
                Digagalkan: {{ hasilImpor.digagalkan }}
              </VChip>
            </div>
            <div v-if="hasilImpor.gagal?.length" class="mt-3 text-error">
              <div class="font-weight-medium mb-1">
                Baris yang gagal:
              </div>
              <ul class="mb-0 pl-5">
                <li v-for="(item, indeks) in hasilImpor.gagal" :key="indeks">
                  Baris {{ item.baris }}: {{ item.alasan }}
                </li>
              </ul>
            </div>
          </VCardText>
        </VCard>

        <div class="overflow-x-auto mt-4">
          <VTable density="compact" style="min-width: 780px;">
            <thead>
              <tr>
                <th class="text-caption text-medium-emphasis text-uppercase">Nama Tempat</th>
                <th class="text-caption text-medium-emphasis text-uppercase">Alamat</th>
                <th class="text-caption text-medium-emphasis text-uppercase">Pejabat</th>
                <th class="text-caption text-medium-emphasis text-uppercase">Status</th>
                <th class="text-caption text-medium-emphasis text-uppercase text-end">Aksi</th>
              </tr>
            </thead>
            <tbody>
              <tr v-if="sedangMuat">
                <td colspan="5" class="text-center text-medium-emphasis py-6">
                  Memuat data...
                </td>
              </tr>
              <tr v-else-if="!daftar.length">
                <td colspan="5" class="text-center text-medium-emphasis py-6">
                  Belum ada tempat tujuan. Tambah manual atau impor dari Excel/CSV.
                </td>
              </tr>
              <tr v-for="item in daftar" v-else :key="item.id">
                <td class="font-weight-medium">{{ item.nama_tempat }}</td>
                <td>{{ item.alamat || '-' }}</td>
                <td>
                  <div>{{ item.pejabat_nama || '-' }}</div>
                  <div class="text-caption text-medium-emphasis">{{ item.pejabat_jabatan || '-' }}</div>
                </td>
                <td>
                  <VChip :color="item.aktif ? 'success' : 'warning'" variant="tonal" size="x-small">
                    {{ item.aktif ? 'Aktif' : 'Nonaktif' }}
                  </VChip>
                </td>
                <td class="text-end">
                  <AksiBaris
                    :aksi-utama="aksiUtamaTujuan()"
                    :aksi-menu="aksiMenuTujuan(item)"
                    :nama-data="item.nama_tempat"
                    dampak-hapus="Surat tugas, SPPD, dan laporan lama tetap menyimpan salinan tujuan ini."
                    @aksi="kunci => jalankanAksiTujuan(item, kunci)"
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
            class="text-center text-body-2 text-medium-emphasis py-6"
          >
            Memuat data...
          </p>
          <p
            v-else-if="!daftar.length"
            class="text-center text-body-2 text-medium-emphasis py-6"
          >
            Belum ada tempat tujuan. Tambah manual atau impor dari Excel/CSV.
          </p>
          <VCard
            v-for="item in daftar"
            v-else
            :key="item.id"
            variant="outlined"
            class="mb-3"
          >
            <VCardText>
              <div class="d-flex align-start justify-space-between gap-2">
                <span class="font-weight-semibold">{{ item.nama_tempat }}</span>
                <VChip
                  :color="item.aktif ? 'success' : 'warning'"
                  variant="tonal"
                  size="x-small"
                >
                  {{ item.aktif ? 'Aktif' : 'Nonaktif' }}
                </VChip>
              </div>
              <div class="text-caption text-medium-emphasis mt-2">
                <div><strong>Alamat:</strong> {{ item.alamat || '-' }}</div>
                <div><strong>Pejabat:</strong> {{ item.pejabat_nama || '-' }}</div>
              </div>
              <div class="d-flex justify-end mt-3 pt-2 border-top">
                <AksiBaris
                  :aksi-utama="aksiUtamaTujuan()"
                  :aksi-menu="aksiMenuTujuan(item)"
                  :nama-data="item.nama_tempat"
                  dampak-hapus="Surat tugas, SPPD, dan laporan lama tetap menyimpan salinan tujuan ini."
                  @aksi="kunci => jalankanAksiTujuan(item, kunci)"
                />
              </div>
            </VCardText>
          </VCard>
        </div>

        <div class="d-flex flex-wrap align-center justify-space-between gap-2 mt-4">
          <span class="text-body-2 text-medium-emphasis">
            Halaman {{ meta.current_page }} dari {{ meta.last_page }}
          </span>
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

    <VDialog v-model="formTampil" max-width="700" scrollable>
      <VCard>
        <VCardTitle>{{ idUbah ? 'Ubah Tempat Tujuan' : 'Tambah Tempat Tujuan' }}</VCardTitle>
        <VDivider />
        <VCardText>
          <VRow>
            <VCol cols="12">
              <VTextField
                v-model="form.nama_tempat"
                label="Nama tempat tujuan *"
                :error-messages="pesanField('nama_tempat')"
              />
            </VCol>
            <VCol cols="12">
              <VTextField v-model="form.alamat" label="Alamat" />
            </VCol>
            <VCol cols="12" sm="6">
              <VTextField v-model="form.pejabat_nama" label="Nama pejabat tujuan" />
            </VCol>
            <VCol cols="12" sm="6">
              <VTextField v-model="form.pejabat_nip" label="NIP pejabat tujuan" />
            </VCol>
            <VCol cols="12" sm="6">
              <VTextField
                v-model="form.pejabat_jabatan"
                label="Jabatan pejabat"
                placeholder="Kepala Sekolah"
              />
            </VCol>
            <VCol cols="12" sm="6" class="d-flex align-center">
              <VCheckbox v-model="form.aktif" label="Aktif" density="compact" hide-details />
            </VCol>
          </VRow>
        </VCardText>
        <VDivider />
        <VCardActions>
          <VSpacer />
          <VBtn variant="tonal" @click="formTampil = false">
            Batal
          </VBtn>
          <VBtn color="primary" :loading="sedangMenyimpan" :disabled="sedangMenyimpan" @click="simpan">
            Simpan
          </VBtn>
        </VCardActions>
      </VCard>
    </VDialog>
  </div>
</template>
