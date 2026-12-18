<script setup>
import { computed, markRaw, onMounted, reactive, ref } from 'vue'
import http, { ambilUrlApi, aturUrlApi } from '@/services/api'
import { auth, gantiPassword, perbaruiAkun } from '@/stores/auth'
import { muatSekolah, sekolah, simpanSekolah, urlGambar } from '@/stores/sekolah'
import { pasangPembaruan, periksaPembaruan, versiTerpasang } from '@/utils/pembaruan'
import { adalahTauri } from '@/utils/tauri'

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

const akun = reactive({ nama: '', username: '' })
const sandi = reactive({ password_lama: '', password: '', password_confirmation: '' })
const alamatApi = ref(ambilUrlApi())
const sedangMenyimpan = ref(false)
const pesanBerhasil = ref('')
const pesanError = ref('')
const kesalahan = ref({})
const kesalahanAkun = ref({})
const kesalahanSandi = ref({})
const sedangMenyimpanAkun = ref(false)
const infoServer = ref(null)
const pesanSalin = ref('')

// Pembaruan aplikasi desktop (GitHub Releases lewat plugin updater).
const aplikasiDesktop = adalahTauri()
const versiAplikasi = ref('')
const infoPembaruan = ref(null)
const sedangCekPembaruan = ref(false)
const sedangPerbarui = ref(false)
const progresPembaruan = ref(null)
const pesanPembaruan = ref('')
const galatPembaruan = ref('')

// Alamat LAN tambahan saat komputer punya lebih dari satu adapter jaringan.
const alamatLain = computed(() =>
  (infoServer.value?.alamat_lan_semua || []).filter(alamat => alamat !== infoServer.value?.alamat_lan),
)

const fieldTeks = [
  { key: 'nama_pemda', label: 'Nama kabupaten/kota' },
  { key: 'nama_dinas', label: 'Nama dinas pendidikan' },
  { key: 'nama_sekolah', label: 'Nama sekolah' },
  { key: 'alamat', label: 'Alamat' },
  { key: 'email', label: 'Email', jenis: 'email' },
  { key: 'telepon', label: 'Telepon' },
  { key: 'kecamatan', label: 'Kecamatan' },
  { key: 'kabupaten', label: 'Kabupaten' },
  { key: 'kota_penandatanganan', label: 'Kota penandatanganan' },
  { key: 'tempat_dikeluarkan', label: 'Tempat SPPD dikeluarkan' },
  { key: 'kepala_sekolah_nama', label: 'Nama kepala sekolah' },
  { key: 'kepala_sekolah_nip', label: 'NIP kepala sekolah' },
  { key: 'bendahara_nama', label: 'Nama bendahara' },
  { key: 'bendahara_nip', label: 'NIP bendahara' },
  { key: 'tembusan_default', label: 'Tembusan', area: true },
  { key: 'teks_perhatian_sppd', label: 'Catatan perhatian di SPPD', area: true },
]

const pilihanTampilan = [
  { key: 'tampilkan_stempel', label: 'Tampilkan stempel' },
  { key: 'tampilkan_paraf', label: 'Tampilkan paraf' },
  { key: 'tampilkan_lembar_kode', label: 'Tampilkan nomor lembar dan kode' },
  { key: 'tampilkan_gaji_pokok', label: 'Tampilkan gaji pokok di SPPD' },
  { key: 'tampilkan_tingkat_biaya', label: 'Tampilkan tingkat biaya di SPPD' },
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

function isiAkun() {
  akun.nama = auth.pengguna?.nama || ''
  akun.username = auth.pengguna?.username || ''
}

async function simpanAkun() {
  sedangMenyimpanAkun.value = true
  pesanError.value = ''
  pesanBerhasil.value = ''
  kesalahanAkun.value = {}
  try {
    const respon = await perbaruiAkun({ ...akun })
    isiAkun()
    pesanBerhasil.value = respon.pesan
  } catch (gagal) {
    kesalahanAkun.value = gagal.kesalahan || {}
    pesanError.value = gagal.pesan || 'Gagal menyimpan akun.'
  } finally {
    sedangMenyimpanAkun.value = false
  }
}

async function simpan() {
  sedangMenyimpan.value = true
  pesanError.value = ''
  pesanBerhasil.value = ''
  kesalahan.value = {}
  try {
    await simpanSekolah({ ...form })
    isiForm(sekolah.data)
    pesanBerhasil.value = 'Data sekolah berhasil disimpan.'
  } catch (gagal) {
    kesalahan.value = gagal.kesalahan || {}
    pesanError.value = gagal.pesan || 'Gagal menyimpan data sekolah.'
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
  pesanBerhasil.value = 'Alamat disimpan. Tutup dan buka kembali aplikasi agar berlaku.'
}

async function cekPembaruan() {
  sedangCekPembaruan.value = true
  pesanPembaruan.value = ''
  galatPembaruan.value = ''
  infoPembaruan.value = null
  progresPembaruan.value = null
  try {
    // Objek Update memakai WeakMap privat (Resource.rid). Vue tidak boleh
    // membungkusnya dengan Proxy, atau this.rid akan gagal saat instalasi.
    infoPembaruan.value = markRaw(await periksaPembaruan())
    pesanPembaruan.value = infoPembaruan.value.pesan || ''
  } catch (gagal) {
    galatPembaruan.value = gagal?.message || 'Pembaruan tidak dapat diperiksa.'
  } finally {
    sedangCekPembaruan.value = false
  }
}

async function perbarui() {
  if (!infoPembaruan.value?.tersedia)
    return

  sedangPerbarui.value = true
  pesanPembaruan.value = ''
  galatPembaruan.value = ''
  progresPembaruan.value = null
  try {
    await pasangPembaruan(infoPembaruan.value.pembaruan, (progres) => {
      progresPembaruan.value = progres
    })
    pesanPembaruan.value = 'Pembaruan terpasang. Aplikasi akan dibuka kembali.'
  } catch (gagal) {
    galatPembaruan.value = gagal?.message || 'Pembaruan gagal dipasang.'
  } finally {
    sedangPerbarui.value = false
  }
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
  isiAkun()
  versiAplikasi.value = await versiTerpasang()

  try {
    isiForm(await muatSekolah())
  } catch (gagal) {
    pesanError.value = gagal.pesan || 'Gagal memuat data sekolah.'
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
      <h1 class="text-h5 font-weight-bold">Pengaturan</h1>
      <p class="text-body-2 text-medium-emphasis mb-0">
        Atur identitas sekolah, akun Anda, dan cara membuka aplikasi dari perangkat lain.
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

    <!-- Akun yang sedang dipakai -->
    <VCard class="mb-5">
      <VCardText>
        <h2 class="text-base font-weight-bold mb-1">Akun Anda</h2>
        <p class="text-body-2 text-medium-emphasis mb-4">
          Nama yang tampil di layar dan nama yang Anda ketik saat masuk dapat diubah di sini.
          Kata sandi diubah terpisah di bawah.
        </p>
        <VForm @submit.prevent="simpanAkun">
          <VRow>
            <VCol
              cols="12"
              sm="6"
            >
              <VTextField
                v-model="akun.nama"
                label="Nama"
                :error-messages="kesalahanAkun.nama || []"
                hint="Nama yang tampil di pojok kanan atas."
                persistent-hint
              />
            </VCol>
            <VCol
              cols="12"
              sm="6"
            >
              <VTextField
                v-model="akun.username"
                label="Nama pengguna"
                :error-messages="kesalahanAkun.username || []"
                hint="Nama yang dipakai untuk masuk."
                persistent-hint
              />
            </VCol>
          </VRow>
          <div class="d-flex justify-end mt-4">
            <VBtn
              type="submit"
              variant="tonal"
              :loading="sedangMenyimpanAkun"
              :disabled="sedangMenyimpanAkun"
            >
              Simpan Perubahan
            </VBtn>
          </div>
        </VForm>
      </VCardText>
    </VCard>

    <!-- Pembaruan aplikasi -->
    <VCard class="mb-5">
      <VCardText>
        <h2 class="text-base font-weight-bold mb-1">Pembaruan aplikasi</h2>
        <p class="text-body-2 text-medium-emphasis mb-4">
          Versi terpasang: <strong>{{ versiAplikasi }}</strong>. Periksa rilis terbaru lalu pasang bila tersedia.
        </p>

        <template v-if="aplikasiDesktop">
          <VAlert
            v-if="infoPembaruan?.tersedia"
            type="info"
            variant="tonal"
            class="mb-4"
          >
            <div class="font-weight-medium mb-1">Versi {{ infoPembaruan.versi }} tersedia</div>
            <div
              v-if="infoPembaruan.catatan"
              class="text-body-2"
            >
              {{ infoPembaruan.catatan }}
            </div>
          </VAlert>

          <VAlert
            v-if="pesanPembaruan"
            type="success"
            variant="tonal"
            prepend-icon="bx-check-circle"
            class="mb-4"
          >
            {{ pesanPembaruan }}
          </VAlert>
          <VAlert
            v-if="galatPembaruan"
            type="error"
            variant="tonal"
            prepend-icon="bx-error-circle"
            class="mb-4"
          >
            {{ galatPembaruan }}
          </VAlert>

          <VProgressLinear
            v-if="sedangPerbarui && progresPembaruan"
            :model-value="progresPembaruan.persentase"
            color="primary"
            height="8"
            class="mb-3"
          />
          <p
            v-if="progresPembaruan"
            class="text-caption text-medium-emphasis mb-3"
          >
            {{ progresPembaruan.pesan }}
          </p>

          <VBtn
            variant="tonal"
            :loading="sedangCekPembaruan || sedangPerbarui"
            :disabled="sedangCekPembaruan || sedangPerbarui"
            @click="infoPembaruan?.tersedia ? perbarui() : cekPembaruan()"
          >
            {{ sedangPerbarui ? 'Memasang...' : (infoPembaruan?.tersedia ? 'Perbarui sekarang' : 'Periksa pembaruan') }}
          </VBtn>
          <p class="text-caption text-medium-emphasis mt-3 mb-0">
            Sebelum memasang, aplikasi membuat cadangan data secara otomatis. Jangan matikan komputer saat proses berjalan.
          </p>
        </template>

        <VAlert
          v-else
          type="info"
          variant="tonal"
        >
          Pembaruan otomatis hanya tersedia saat aplikasi dibuka dari komputer utama, bukan lewat browser di perangkat lain.
        </VAlert>
      </VCardText>
    </VCard>

    <!-- Identitas dan elemen cetakan -->
    <VCard class="mb-5">
      <VCardText>
        <VForm @submit.prevent="simpan">
          <h2 class="text-base font-weight-bold mb-1">Identitas sekolah</h2>
          <p class="text-body-2 text-medium-emphasis mb-4">
            Isian ini muncul pada kop surat, SPPD, dan laporan.
          </p>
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

          <h2 class="text-base font-weight-bold mt-6 mb-1">Yang ditampilkan di dokumen</h2>
          <p class="text-body-2 text-medium-emphasis mb-3">
            Centang hanya bila dinas Anda mewajibkannya. Yang tidak dicentang tetap disediakan untuk diisi tangan.
          </p>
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
              Simpan data sekolah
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
            <h2 class="text-base font-weight-bold mb-1">Kata sandi</h2>
            <p class="text-body-2 text-medium-emphasis mb-4">
              Pakai minimal 8 karakter. Ketik kata sandi yang baru dua kali agar tidak salah ketik.
            </p>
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
              label="Ketik ulang kata sandi baru"
              type="password"
              class="mb-3"
            />
            <VBtn
              variant="tonal"
              @click="simpanSandi"
            >
              Simpan kata sandi
            </VBtn>
          </VCardText>
        </VCard>
      </VCol>
    </VRow>

    <!-- Alamat API & akses LAN -->
    <VCard>
      <VCardText>
        <h2 class="text-base font-weight-bold mb-2">Buka dari laptop atau HP lain</h2>
        <p class="text-body-2 text-medium-emphasis mb-4">
          Aplikasi di komputer ini juga bisa dibuka dari perangkat lain yang terhubung ke Wi-Fi/jaringan
          sekolah yang sama. Di komputer ini tetap memakai aplikasi; di perangkat lain cukup memakai browser.
        </p>

        <VAlert
          v-if="infoServer?.alamat_lan"
          type="info"
          variant="tonal"
          class="mb-4"
        >
          <div class="d-flex flex-column flex-sm-row align-sm-center justify-space-between gap-3">
            <div>
              <div class="text-caption text-medium-emphasis">Alamat yang diketik di perangkat lain</div>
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
          Alamat jaringan belum ditemukan. Pastikan komputer terhubung ke Wi-Fi sekolah dan
          izinkan aplikasi saat Windows Firewall bertanya (pilih <strong>Jaringan privat</strong>).
        </VAlert>

        <div
          v-if="alamatLain.length"
          class="mb-4"
        >
          <div class="text-caption text-medium-emphasis mb-1">
            Alamat lain yang ditemukan (salin yang sesuai jaringan sekolah):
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
          <li>Biarkan aplikasi ini tetap terbuka di komputer utama.</li>
          <li>Saat Windows Firewall bertanya, pilih <strong>Jaringan privat</strong> lalu klik Izinkan.</li>
          <li>Di laptop/HP lain, buka browser lalu ketik alamat di atas.</li>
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
            label="Alamat untuk membuka aplikasi"
            placeholder="/api atau http://192.168.1.10:8000/api"
            class="flex-grow-1"
            style="max-width: 420px;"
          />
          <VBtn
            variant="tonal"
            class="align-self-start mt-1"
            @click="simpanAlamat"
          >
            Simpan alamat
          </VBtn>
        </div>
        <p class="text-caption text-medium-emphasis mt-3 mb-0">
          Bila firewall menolak: {{ infoServer?.catatan_firewall || 'pilih Jaringan privat saat pertanyaan Windows Firewall muncul.' }}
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
