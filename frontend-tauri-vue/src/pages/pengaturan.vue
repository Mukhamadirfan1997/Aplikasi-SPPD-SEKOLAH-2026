<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import http, { ambilUrlApi, aturUrlApi } from '@/services/api'
import { gantiPassword } from '@/stores/auth'
import { muatSekolah, sekolah, simpanSekolah, urlGambar } from '@/stores/sekolah'

const form = reactive({
  nama_pemda: '',
  nama_dinas: '',
  nama_sekolah: '',
  alamat: '',
  email: '',
  telepon: '',
  kecamatan: '',
  kabupaten: '',
  kota_penandatanganan: '',
  tempat_dikeluarkan: '',
  kepala_sekolah_nama: '',
  kepala_sekolah_nip: '',
  bendahara_nama: '',
  bendahara_nip: '',
  tembusan_default: '',
  teks_perhatian_sppd: '',
  tampilkan_stempel: false,
  tampilkan_paraf: false,
  tampilkan_lembar_kode: false,
  tampilkan_gaji_pokok: false,
  tampilkan_tingkat_biaya: false,
})

const sandi = reactive({ password_lama: '', password: '', password_confirmation: '' })
const alamatApi = ref(ambilUrlApi())
const sedangMenyimpan = ref(false)
const pesanBerhasil = ref('')
const pesanError = ref('')
const kesalahan = ref({})
const kesalahanSandi = ref({})
const infoServer = ref(null)
const pesanSalin = ref('')

// Alamat LAN tambahan saat komputer punya lebih dari satu adapter jaringan.
const alamatLain = computed(() =>
  (infoServer.value?.alamat_lan_semua || []).filter(alamat => alamat !== infoServer.value?.alamat_lan),
)

const fieldTeks = [
  { key: 'nama_pemda', label: 'Nama pemda' },
  { key: 'nama_dinas', label: 'Nama dinas' },
  { key: 'nama_sekolah', label: 'Nama sekolah' },
  { key: 'alamat', label: 'Alamat' },
  { key: 'email', label: 'Email', jenis: 'email' },
  { key: 'telepon', label: 'Telepon' },
  { key: 'kecamatan', label: 'Kecamatan' },
  { key: 'kabupaten', label: 'Kabupaten' },
  { key: 'kota_penandatanganan', label: 'Kota penandatanganan' },
  { key: 'tempat_dikeluarkan', label: 'Tempat dikeluarkan SPPD' },
  { key: 'kepala_sekolah_nama', label: 'Nama kepala sekolah' },
  { key: 'kepala_sekolah_nip', label: 'NIP kepala sekolah' },
  { key: 'bendahara_nama', label: 'Nama bendahara' },
  { key: 'bendahara_nip', label: 'NIP bendahara' },
  { key: 'tembusan_default', label: 'Tembusan', area: true },
  { key: 'teks_perhatian_sppd', label: 'Teks PERHATIAN SPPD', area: true },
]

const pilihanTampilan = [
  { key: 'tampilkan_stempel', label: 'Tampilkan stempel' },
  { key: 'tampilkan_paraf', label: 'Tampilkan paraf' },
  { key: 'tampilkan_lembar_kode', label: 'Tampilkan lembar dan kode nomor' },
  { key: 'tampilkan_gaji_pokok', label: 'Tampilkan gaji pokok' },
  { key: 'tampilkan_tingkat_biaya', label: 'Tampilkan tingkat biaya' },
]

function isiForm(data) {
  if (!data) return
  Object.keys(form).forEach((kunci) => {
    form[kunci] = data[kunci] ?? (typeof form[kunci] === 'boolean' ? false : '')
  })
}

function pesanField(kunci) {
  return kesalahan.value[kunci]?.[0] || ''
}

async function simpan() {
  sedangMenyimpan.value = true
  pesanError.value = ''
  pesanBerhasil.value = ''
  kesalahan.value = {}
  try {
    const data = await simpanSekolah({ ...form })
    isiForm(data)
    pesanBerhasil.value = 'Pengaturan sekolah berhasil disimpan.'
  } catch (gagal) {
    kesalahan.value = gagal.kesalahan || {}
    pesanError.value = gagal.pesan || 'Gagal menyimpan pengaturan.'
  } finally {
    sedangMenyimpan.value = false
  }
}

async function unggah(event, jenis) {
  const berkas = event.target.files?.[0]
  if (!berkas) return

  const data = new FormData()
  data.append('file', berkas)
  data.append('jenis', jenis)
  pesanError.value = ''

  try {
    const respon = await http.post('/pengaturan-sekolah/logo', data)
    pesanBerhasil.value = respon.data.pesan
    await muatSekolah()
  } catch (gagal) {
    pesanError.value = gagal.pesan || 'Gagal mengunggah gambar.'
    if (gagal.kesalahan?.file) pesanError.value = gagal.kesalahan.file[0]
  } finally {
    event.target.value = ''
  }
}

async function simpanSandi() {
  pesanError.value = ''
  pesanBerhasil.value = ''
  kesalahanSandi.value = {}
  try {
    const respon = await gantiPassword({ ...sandi })
    pesanBerhasil.value = respon.pesan
    Object.keys(sandi).forEach((kunci) => { sandi[kunci] = '' })
  } catch (gagal) {
    kesalahanSandi.value = gagal.kesalahan || {}
    pesanError.value = gagal.pesan || 'Gagal mengubah kata sandi.'
  }
}

function simpanAlamat() {
  aturUrlApi(alamatApi.value)
  pesanBerhasil.value = 'Alamat API disimpan. Muat ulang aplikasi untuk memakainya.'
}

async function salinAlamat(teks) {
  if (!teks) return
  try {
    await navigator.clipboard.writeText(teks)
    pesanSalin.value = 'Alamat disalin ke papan klip.'
    setTimeout(() => { pesanSalin.value = '' }, 2500)
  } catch {
    pesanSalin.value = 'Tidak dapat menyalin otomatis; salin alamat secara manual.'
  }
}

onMounted(async () => {
  try {
    isiForm(await muatSekolah())
  } catch (gagal) {
    pesanError.value = gagal.pesan || 'Gagal memuat pengaturan sekolah.'
  }

  try {
    const respon = await http.get('/server-info')
    infoServer.value = respon.data.data
  } catch {
    infoServer.value = null
  }
})
</script>

<template>
  <div>
    <!-- Judul halaman -->
    <div class="mb-5">
      <h1 class="text-h5 font-weight-bold">Pengaturan Sekolah</h1>
      <p class="text-body-2 text-medium-emphasis mb-0">
        Data ini dipakai pada kop surat, SPPD, dan laporan.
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

    <!-- Identitas dan elemen cetakan -->
    <VCard class="mb-5">
      <VCardText>
        <VForm @submit.prevent="simpan">
          <h2 class="text-base font-weight-bold mb-4">Identitas sekolah</h2>
          <VRow>
            <VCol
              v-for="field in fieldTeks"
              :key="field.key"
              cols="12"
              sm="6"
            >
              <VTextarea
                v-if="field.area"
                v-model="form[field.key]"
                :label="field.label"
                :error-messages="pesanField(field.key)"
                rows="3"
              />
              <VTextField
                v-else
                v-model="form[field.key]"
                :label="field.label"
                :type="field.jenis || 'text'"
                :error-messages="pesanField(field.key)"
              />
            </VCol>
          </VRow>

          <h2 class="text-base font-weight-bold mt-6 mb-3">Elemen tambahan cetakan</h2>
          <VRow>
            <VCol
              v-for="opsi in pilihanTampilan"
              :key="opsi.key"
              cols="12"
              sm="6"
            >
              <VCheckbox
                v-model="form[opsi.key]"
                :label="opsi.label"
              />
            </VCol>
          </VRow>

          <div class="d-flex justify-end mt-4">
            <VBtn
              type="submit"
              :loading="sedangMenyimpan"
              :disabled="sedangMenyimpan"
            >
              Simpan Pengaturan
            </VBtn>
          </div>
        </VForm>
      </VCardText>
    </VCard>

    <VRow class="mb-5">
      <!-- Logo dan stempel -->
      <VCol
        cols="12"
        sm="6"
      >
        <VCard>
          <VCardText>
            <h2 class="text-base font-weight-bold mb-4">Logo &amp; stempel</h2>
            <div class="mb-4">
              <p class="text-subtitle-2 font-weight-medium mb-2">Logo sekolah</p>
              <VImg
                v-if="urlGambar(sekolah.data?.logo_path)"
                :src="urlGambar(sekolah.data?.logo_path)"
                alt="Logo sekolah"
                max-width="80"
                max-height="80"
                class="gambar-pratinjau mb-2"
              />
              <input
                type="file"
                accept="image/png,image/jpeg"
                class="berkas-input"
                @change="unggah($event, 'logo')"
              />
            </div>
            <div>
              <p class="text-subtitle-2 font-weight-medium mb-2">Stempel (PNG transparan)</p>
              <VImg
                v-if="urlGambar(sekolah.data?.stempel_path)"
                :src="urlGambar(sekolah.data?.stempel_path)"
                alt="Stempel sekolah"
                max-width="80"
                max-height="80"
                class="gambar-pratinjau mb-2"
              />
              <input
                type="file"
                accept="image/png,image/jpeg"
                class="berkas-input"
                @change="unggah($event, 'stempel')"
              />
            </div>
          </VCardText>
        </VCard>
      </VCol>

      <!-- Ganti kata sandi -->
      <VCol
        cols="12"
        sm="6"
      >
        <VCard>
          <VCardText>
            <h2 class="text-base font-weight-bold mb-4">Ganti kata sandi</h2>
            <VTextField
              v-model="sandi.password_lama"
              label="Kata sandi lama"
              type="password"
              :error-messages="kesalahanSandi.password_lama || []"
              class="mb-3"
            />
            <VTextField
              v-model="sandi.password"
              label="Kata sandi baru"
              type="password"
              :error-messages="kesalahanSandi.password || []"
              class="mb-3"
            />
            <VTextField
              v-model="sandi.password_confirmation"
              label="Ulangi kata sandi baru"
              type="password"
              class="mb-3"
            />
            <VBtn
              variant="tonal"
              @click="simpanSandi"
            >
              Ubah Kata Sandi
            </VBtn>
          </VCardText>
        </VCard>
      </VCol>
    </VRow>

    <!-- Alamat API & akses LAN -->
    <VCard>
      <VCardText>
        <h2 class="text-base font-weight-bold mb-2">Alamat API &amp; akses LAN</h2>
        <p class="text-body-2 text-medium-emphasis mb-4">
          Perangkat lain di jaringan sekolah dapat membuka aplikasi lewat alamat server komputer host.
          Hanya komputer host yang memakai aplikasi Tauri; perangkat lain cukup memakai browser.
        </p>

        <VAlert
          v-if="infoServer?.alamat_lan"
          type="info"
          variant="tonal"
          class="mb-4"
        >
          <div class="d-flex flex-column flex-sm-row align-sm-center justify-space-between gap-3">
            <div>
              <div class="text-caption text-medium-emphasis">Alamat untuk perangkat lain (LAN)</div>
              <div class="text-subtitle-1 font-weight-bold">{{ infoServer.alamat_lan }}</div>
            </div>
            <VBtn
              size="small"
              variant="tonal"
              prepend-icon="bx-copy"
              @click="salinAlamat(infoServer.alamat_lan)"
            >
              Salin
            </VBtn>
          </div>
        </VAlert>

        <VAlert
          v-else
          type="warning"
          variant="tonal"
          class="mb-4"
        >
          Alamat LAN belum terdeteksi. Pastikan komputer terhubung ke Wi-Fi/LAN sekolah dan
          Windows Firewall mengizinkan aplikasi ini pada <strong>jaringan privat</strong>.
        </VAlert>

        <div
          v-if="alamatLain.length"
          class="mb-4"
        >
          <div class="text-caption text-medium-emphasis mb-1">
            Alamat lain yang terdeteksi (pilih yang sesuai jaringan sekolah):
          </div>
          <div class="d-flex flex-wrap gap-2">
            <VChip
              v-for="alamat in alamatLain"
              :key="alamat"
              size="small"
              variant="tonal"
              prepend-icon="bx-copy"
              @click="salinAlamat(alamat)"
            >
              {{ alamat }}
            </VChip>
          </div>
        </div>

        <ol class="text-body-2 text-medium-emphasis ps-5 mb-4">
          <li>Buka aplikasi ini di komputer host.</li>
          <li>Saat Windows Firewall bertanya, centang <strong>Jaringan privat</strong> lalu Izinkan.</li>
          <li>Di perangkat lain, buka browser dan ketik alamat LAN di atas.</li>
        </ol>

        <VAlert
          v-if="pesanSalin"
          type="success"
          variant="tonal"
          density="compact"
          class="mb-4"
        >
          {{ pesanSalin }}
        </VAlert>

        <div class="d-flex flex-wrap gap-2">
          <VTextField
            v-model="alamatApi"
            label="Alamat API"
            placeholder="/api atau http://192.168.1.10:8000/api"
            class="flex-grow-1"
            style="max-width: 420px;"
          />
          <VBtn
            variant="tonal"
            class="align-self-start mt-1"
            @click="simpanAlamat"
          >
            Simpan Alamat API
          </VBtn>
        </div>
        <p class="text-caption text-medium-emphasis mt-3 mb-0">
          Catatan firewall: {{ infoServer?.catatan_firewall || 'Pilih jaringan privat saat dialog Windows Firewall muncul.' }}
        </p>
      </VCardText>
    </VCard>
  </div>
</template>

<style scoped>
/* Pastikan logo dan stempel tampil utuh tanpa terpotong. */
.gambar-pratinjau :deep(.v-img__img) {
  object-fit: contain;
}

/* Input berkas memakai gaya sederhana agar tetap menyerupai kolom formulir. */
.berkas-input {
  display: block;
  inline-size: 100%;
  font-size: 0.875rem;
  padding-block: 0.5rem;
}
</style>
