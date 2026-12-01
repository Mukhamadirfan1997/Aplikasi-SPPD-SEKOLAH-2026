<script setup>
import { computed, onMounted, ref } from 'vue'
import http, { unduhBerkas } from '@/services/api'
import { adalahTauri, dialogTauri, panggilTauri } from '@/utils/tauri'

const daftar = ref([])
const folderBawaan = ref('')
const terakhir = ref(null)
const perluPengingat = ref(false)
const hariSejak = ref(null)
const memuat = ref(true)
const sedangCadang = ref(false)
const sedangPulih = ref(false)
const pesanBerhasil = ref('')
const pesanError = ref('')
const berkasRestore = ref(null)
const dialogRestore = ref(false)
const dialogRestoreSelesai = ref(false)
const hasilRestore = ref(null)
const inputBerkas = ref(null)

const tauri = adalahTauri()

const teksTerakhir = computed(() => {
  if (!terakhir.value)
    return 'Belum pernah ada cadangan.'
  return `Cadangan terakhir: ${formatWaktu(terakhir.value)}`
})

function formatWaktu(nilai) {
  if (!nilai)
    return '-'
  try {
    return new Intl.DateTimeFormat('id-ID', {
      dateStyle: 'long',
      timeStyle: 'short',
    }).format(new Date(nilai))
  }
  catch {
    return nilai
  }
}

function formatUkuran(byte) {
  if (!byte)
    return '0 KB'
  if (byte < 1024 * 1024)
    return `${(byte / 1024).toFixed(1)} KB`
  return `${(byte / (1024 * 1024)).toFixed(1)} MB`
}

async function muatDaftar() {
  memuat.value = true
  try {
    const respon = await http.get('/backup/daftar')
    daftar.value = respon.data.data || []
    folderBawaan.value = respon.data.folder_bawaan || ''
    terakhir.value = respon.data.terakhir
    perluPengingat.value = Boolean(respon.data.perlu_pengingat)
    hariSejak.value = respon.data.hari_sejak_terakhir
  }
  catch (gagal) {
    pesanError.value = gagal.pesan || 'Gagal memuat daftar cadangan.'
  }
  finally {
    memuat.value = false
  }
}

async function cadangkan() {
  sedangCadang.value = true
  pesanBerhasil.value = ''
  pesanError.value = ''

  try {
    if (tauri) {
      const dialog = await dialogTauri()
      const pilihan = await dialog.open({
        directory: true,
        multiple: false,
        title: 'Pilih folder untuk menyimpan cadangan',
        defaultPath: folderBawaan.value || undefined,
      })
      const folder = typeof pilihan === 'string' ? pilihan : pilihan?.path

      if (!folder)
        return

      const respon = await http.post('/backup', { folder })
      pesanBerhasil.value = `Cadangan berhasil disimpan di: ${respon.data.data.path}`
      await muatDaftar()
    }
    else {
      await unduhBerkas('/backup', '', { metode: 'post' })
      pesanBerhasil.value = 'Cadangan berhasil diunduh. Simpan berkas .zip di folder yang aman.'
      await muatDaftar()
    }
  }
  catch (gagal) {
    pesanError.value = gagal.pesan || 'Gagal membuat cadangan.'
  }
  finally {
    sedangCadang.value = false
  }
}

function pilihBerkas(event) {
  const berkas = event.target.files?.[0] || null
  if (!berkas)
    return

  if (!berkas.name.toLowerCase().endsWith('.zip')) {
    pesanError.value = 'Berkas cadangan harus berekstensi .zip.'
    event.target.value = ''
    return
  }

  berkasRestore.value = berkas
  dialogRestore.value = true
}

async function pulihkan() {
  if (!berkasRestore.value)
    return

  sedangPulih.value = true
  pesanBerhasil.value = ''
  pesanError.value = ''

  const data = new FormData()
  data.append('file', berkasRestore.value)

  try {
    const respon = await http.post('/restore', data, { timeout: 600000 })
    hasilRestore.value = respon.data.data || {}
    dialogRestore.value = false
    dialogRestoreSelesai.value = true
    berkasRestore.value = null
    if (inputBerkas.value)
      inputBerkas.value.value = ''
  }
  catch (gagal) {
    pesanError.value = gagal.kesalahan?.file?.[0] || gagal.pesan || 'Gagal memulihkan cadangan.'
    dialogRestore.value = false
  }
  finally {
    sedangPulih.value = false
  }
}

async function mulaiUlang() {
  if (tauri) {
    try {
      await panggilTauri('mulai_ulang_aplikasi')
    }
    catch {
      // Tetap muat ulang tampilan bila perintah Rust tidak tersedia.
    }
  }
  window.location.reload()
}

onMounted(muatDaftar)
</script>

<template>
  <div>
    <div class="mb-5">
      <h1 class="text-h5 font-weight-bold">Cadangan Data</h1>
      <p class="text-body-2 text-medium-emphasis mb-0">
        Cadangkan seluruh database dan gambar kop (logo/stempel) dalam satu berkas .zip.
      </p>
    </div>

    <VAlert
      v-if="pesanBerhasil"
      type="success"
      variant="tonal"
      prepend-icon="bx-check-circle"
      class="mb-4"
      closable
      @click:close="pesanBerhasil = ''"
    >
      {{ pesanBerhasil }}
    </VAlert>
    <VAlert
      v-if="pesanError"
      type="error"
      variant="tonal"
      prepend-icon="bx-error-circle"
      class="mb-4"
      closable
      @click:close="pesanError = ''"
    >
      {{ pesanError }}
    </VAlert>
    <VAlert
      v-if="perluPengingat"
      type="warning"
      variant="tonal"
      prepend-icon="bx-error"
      class="mb-4"
    >
      <strong>Waktunya mencadangkan data.</strong>
      {{ hariSejak === null ? 'Belum pernah ada cadangan.' : `Cadangan terakhir ${hariSejak} hari lalu.` }}
      Disarankan mencadangkan minimal seminggu sekali.
    </VAlert>

    <VRow>
      <VCol cols="12" md="7">
        <VCard class="mb-5">
          <VCardText>
            <h2 class="text-base font-weight-bold mb-2">Buat cadangan</h2>
            <p class="text-body-2 text-medium-emphasis mb-4">
              Berkas disimpan sebagai
              <code>cadangan-sppd_YYYY-MM-DD_HHmm.zip</code>.
              <template v-if="tauri">
                Anda akan diminta memilih folder; bawaan folder Dokumen/SPPD-Cadangan.
              </template>
              <template v-else>
                Di browser LAN berkas langsung diunduh; simpan di tempat yang aman.
              </template>
            </p>
            <VBtn
              color="primary"
              prepend-icon="bx-archive"
              :loading="sedangCadang"
              :disabled="sedangCadang || sedangPulih"
              @click="cadangkan"
            >
              Cadangkan Sekarang
            </VBtn>
            <p class="text-caption text-medium-emphasis mt-4 mb-0">
              {{ teksTerakhir }}
            </p>
          </VCardText>
        </VCard>

        <VCard>
          <VCardText>
            <h2 class="text-base font-weight-bold mb-2">Pulihkan dari cadangan</h2>
            <VAlert
              type="error"
              variant="tonal"
              class="mb-4"
              icon="bx-error"
            >
              <strong>Perhatian:</strong> seluruh data saat ini akan diganti dengan isi cadangan.
              Aplikasi otomatis membuat cadangan pengaman sebelum pemulihan dijalankan.
            </VAlert>
            <input
              ref="inputBerkas"
              type="file"
              accept=".zip,application/zip"
              class="berkas-input"
              :disabled="sedangCadang || sedangPulih"
              @change="pilihBerkas"
            >
            <p class="text-caption text-medium-emphasis mt-3 mb-0">
              Hanya berkas .zip buatan aplikasi ini yang diterima. Cadangan dari versi aplikasi
              yang lebih baru akan ditolak tanpa mengubah data.
            </p>
          </VCardText>
        </VCard>
      </VCol>

      <VCol cols="12" md="5">
        <VCard>
          <VCardText>
            <div class="d-flex align-center justify-space-between mb-3">
              <h2 class="text-base font-weight-bold mb-0">Cadangan terakhir</h2>
              <VBtn
                icon="bx-refresh"
                variant="text"
                size="small"
                :loading="memuat"
                @click="muatDaftar"
              />
            </div>

            <VProgressLinear
              v-if="memuat"
              indeterminate
              color="primary"
              class="mb-3"
            />

            <p
              v-else-if="!daftar.length"
              class="text-body-2 text-medium-emphasis mb-0"
            >
              Belum ada berkas cadangan di folder bawaan.
            </p>

            <VList
              v-else
              density="compact"
              class="daftar-cadangan"
            >
              <VListItem
                v-for="item in daftar.slice(0, 10)"
                :key="item.path"
                :subtitle="`${formatUkuran(item.ukuran)} · ${formatWaktu(item.diubah_pada)}`"
                :title="item.nama"
              >
                <template #prepend>
                  <VIcon
                    icon="bx-archive"
                    color="primary"
                  />
                </template>
              </VListItem>
            </VList>

            <p class="text-caption text-medium-emphasis mt-4 mb-0">
              Folder bawaan: <code>{{ folderBawaan || 'Dokumen/SPPD-Cadangan' }}</code>
            </p>
          </VCardText>
        </VCard>
      </VCol>
    </VRow>

    <!-- Konfirmasi sebelum memulihkan -->
    <VDialog
      v-model="dialogRestore"
      max-width="520"
    >
      <VCard>
        <VCardTitle class="text-h6">
          Pulihkan data dari cadangan?
        </VCardTitle>
        <VCardText>
          <p class="mb-3">
            Berkas: <strong>{{ berkasRestore?.name }}</strong>
          </p>
          <VAlert
            type="error"
            variant="tonal"
          >
            Semua data saat ini (akun, pegawai, surat tugas, SPPD, laporan, logo, dan stempel)
            akan <strong>diganti</strong> dengan isi cadangan. Cadangan pengaman kondisi saat ini
            dibuat otomatis sebelum proses berjalan.
          </VAlert>
        </VCardText>
        <VCardActions>
          <VSpacer />
          <VBtn
            variant="text"
            :disabled="sedangPulih"
            @click="dialogRestore = false"
          >
            Batal
          </VBtn>
          <VBtn
            color="error"
            :loading="sedangPulih"
            @click="pulihkan"
          >
            Ya, Pulihkan
          </VBtn>
        </VCardActions>
      </VCard>
    </VDialog>

    <!-- Restore selesai: minta aplikasi dimulai ulang -->
    <VDialog
      v-model="dialogRestoreSelesai"
      max-width="560"
      persistent
    >
      <VCard>
        <VCardTitle class="text-h6">
          Pemulihan berhasil
        </VCardTitle>
        <VCardText>
          <p class="mb-3">
            Data sudah dipulihkan. Aplikasi perlu dimulai ulang agar server memakai database baru.
          </p>
          <p
            v-if="hasilRestore?.cadangan_otomatis"
            class="text-body-2 text-medium-emphasis mb-0"
          >
            Cadangan pengaman sebelum restore:
            <code>{{ hasilRestore.cadangan_otomatis }}</code>
          </p>
        </VCardText>
        <VCardActions>
          <VSpacer />
          <VBtn
            color="primary"
            prepend-icon="bx-refresh"
            @click="mulaiUlang"
          >
            Mulai Ulang Aplikasi
          </VBtn>
        </VCardActions>
      </VCard>
    </VDialog>
  </div>
</template>

<style scoped>
.berkas-input {
  display: block;
  inline-size: 100%;
  font-size: 0.875rem;
  padding-block: 0.5rem;
}

.daftar-cadangan {
  max-block-size: 22rem;
  overflow-y: auto;
}
</style>
