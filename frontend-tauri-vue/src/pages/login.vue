<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import { useRouter } from 'vue-router'
import { ambilUrlApi, aturUrlApi } from '@/services/api'
import { auth, daftar, masuk, statusPendaftaran, sudahMasuk } from '@/stores/auth'
import { muatSekolah } from '@/stores/sekolah'

const router = useRouter()
const mode = ref('masuk')
const pendaftaranTersedia = ref(false)
const sedangKirim = ref(false)
const sedangPeriksa = ref(true)
const pesanError = ref('')
const kesalahan = ref({})
const sandiTerlihat = ref(false)
const serverTidakTersedia = ref(false)
const sesiMasihAda = ref(false)
const alamatApi = ref(ambilUrlApi())

const akun = reactive({
  nama: '',
  username: '',
  password: '',
  password_confirmation: '',
})

const sekolahBaru = reactive({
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
})

const fieldAkun = [
  { key: 'nama', label: 'Nama akun', wajib: true },
  { key: 'username', label: 'Nama pengguna', wajib: true },
  { key: 'password', label: 'Kata sandi', wajib: true, jenis: 'password' },
  { key: 'password_confirmation', label: 'Ulangi kata sandi', wajib: true, jenis: 'password' },
]

const fieldSekolah = [
  { key: 'nama_pemda', label: 'Nama pemda', wajib: true },
  { key: 'nama_dinas', label: 'Nama dinas', wajib: true },
  { key: 'nama_sekolah', label: 'Nama sekolah', wajib: true },
  { key: 'alamat', label: 'Alamat sekolah' },
  { key: 'email', label: 'Email', jenis: 'email' },
  { key: 'telepon', label: 'Telepon' },
  { key: 'kecamatan', label: 'Kecamatan' },
  { key: 'kabupaten', label: 'Kabupaten' },
  { key: 'kota_penandatanganan', label: 'Kota penandatanganan' },
  { key: 'tempat_dikeluarkan', label: 'Tempat dikeluarkan SPPD' },
  { key: 'kepala_sekolah_nama', label: 'Nama kepala sekolah', wajib: true },
  { key: 'kepala_sekolah_nip', label: 'NIP kepala sekolah' },
  { key: 'bendahara_nama', label: 'Nama bendahara' },
  { key: 'bendahara_nip', label: 'NIP bendahara' },
  { key: 'tembusan_default', label: 'Tembusan', area: true },
  { key: 'teks_perhatian_sppd', label: 'Teks PERHATIAN SPPD', area: true },
]

const judul = computed(() => (mode.value === 'daftar' ? 'Pendaftaran Awal Aplikasi' : 'Masuk ke Aplikasi SPPD'))
const subJudul = computed(() => (mode.value === 'daftar'
  ? 'Isi akun dan data sekolah sekali saja. Akun aplikasi bersifat tunggal.'
  : 'Masukkan nama pengguna dan kata sandi yang sudah terdaftar.'))

function pesanField(kunci) {
  return kesalahan.value[kunci]?.[0] || ''
}

async function kirim() {
  sedangKirim.value = true
  pesanError.value = ''
  kesalahan.value = {}

  try {
    if (mode.value === 'daftar') {
      await daftar({ ...akun, ...sekolahBaru })
    } else {
      await masuk({ username: akun.username, password: akun.password })
    }
    await muatSekolah()
    router.push({ name: 'beranda' })
  } catch (gagal) {
    pesanError.value = gagal.pesan || 'Gagal memproses data.'
    kesalahan.value = gagal.kesalahan || {}
  } finally {
    sedangKirim.value = false
  }
}

async function periksaStatus() {
  sedangPeriksa.value = true
  pesanError.value = ''
  serverTidakTersedia.value = false
  sesiMasihAda.value = false
  try {
    const status = await statusPendaftaran()
    pendaftaranTersedia.value = status.tersedia
    mode.value = status.tersedia ? 'daftar' : 'masuk'
    sesiMasihAda.value = !status.tersedia && sudahMasuk.value
  } catch (gagal) {
    if (gagal.status === 0) {
      serverTidakTersedia.value = true
      pesanError.value = 'Server belum tersedia. Periksa alamat API lalu coba lagi.'
    } else {
      pesanError.value = gagal.pesan || 'Gagal memeriksa status pendaftaran.'
    }
  } finally {
    sedangPeriksa.value = false
  }
}

function cobaLagi() {
  aturUrlApi(alamatApi.value)
  periksaStatus()
}

onMounted(periksaStatus)
</script>

<template>
  <div class="auth-wrapper d-flex align-center justify-center pa-4">
    <div
      class="w-100 login-kontainer"
      :class="{ 'login-kontainer--lebar': mode === 'daftar' }"
    >
      <VCard class="login-kartu overflow-hidden">
        <VCardText class="pa-6 pa-sm-8">
          <!-- Kop kartu: penanda aplikasi, judul, dan petunjuk singkat. -->
          <div class="text-center mb-6">
            <div class="login-mark mx-auto mb-4">
              <VIcon icon="bx-file-blank" size="30" />
            </div>
            <h1 class="text-h5 font-weight-bold mb-2">{{ judul }}</h1>
            <p class="text-body-2 text-medium-emphasis mb-0">{{ subJudul }}</p>
          </div>

          <VAlert
            v-if="sesiMasihAda"
            type="info"
            variant="tonal"
            class="mb-4"
          >
            <div class="d-flex flex-column flex-sm-row align-sm-center justify-space-between gap-3">
              <span class="text-body-2">
                Anda masih masuk sebagai <strong>{{ auth.pengguna?.nama || 'pengguna' }}</strong>.
              </span>
              <VBtn
                size="small"
                variant="text"
                color="info"
                class="text-none"
                @click="router.push({ name: 'beranda' })"
              >
                Buka Beranda
              </VBtn>
            </div>
          </VAlert>

          <VAlert
            v-if="pesanError"
            type="error"
            variant="tonal"
            class="mb-4"
            closable
          >
            {{ pesanError }}
          </VAlert>

          <VProgressLinear
            v-if="sedangPeriksa"
            indeterminate
            color="primary"
            class="mb-n6"
          />

          <!---panel koneksi: muncul bila alamat API belum dapat dijangkau.-->
          <template v-else-if="serverTidakTersedia">
            <VDivider class="mb-6" />
            <h2 class="text-subtitle-1 font-weight-bold mb-2">Koneksi ke server belum tersedia</h2>
            <p class="text-body-2 text-medium-emphasis mb-4">
              Pastikan server aplikasi sudah berjalan. Pada aplikasi Tauri, alamat API juga bisa diubah
              ke alamat komputer host, misalnya <code>http://192.168.1.10:8000/api</code>.
            </p>
            <VTextField
              v-model="alamatApi"
              label="Alamat API"
              placeholder="/api"
              prepend-inner-icon="bx-link"
              hint="Contoh: /api untuk browser, http://IP-HOST:8000/api untuk Tauri"
              persistent-hint
            />
            <VBtn
              color="primary"
              block
              size="large"
              prepend-icon="bx-refresh"
              class="mt-4"
              :loading="sedangPeriksa"
              @click="cobaLagi"
            >
              Simpan &amp; coba lagi
            </VBtn>
          </template>

          <form
            v-else
            @submit.prevent="kirim"
          >
            <VDivider class="mb-6" />

            <VAlert
              v-if="mode === 'daftar'"
              type="warning"
              variant="tonal"
              prepend-icon="bx-shield-quarter"
              class="mb-5"
            >
              <strong>Daftarkan akun sekarang di komputer ini.</strong>
              Selama akun pertama belum dibuat, siapa pun yang terhubung ke jaringan sekolah dapat
              membuka halaman ini dan membuat akun. Setelah akun jadi, pendaftaran otomatis ditutup.
            </VAlert>

            <template v-if="mode === 'masuk'">
              <VTextField
                v-model="akun.username"
                label="Nama pengguna"
                prepend-inner-icon="bx-user"
                autocomplete="username"
                autofocus
                :error-messages="pesanField('username')"
              />
              <VTextField
                v-model="akun.password"
                label="Kata sandi"
                prepend-inner-icon="bx-lock-alt"
                :append-inner-icon="sandiTerlihat ? 'bx-hide' : 'bx-show'"
                :type="sandiTerlihat ? 'text' : 'password'"
                autocomplete="current-password"
                class="mt-3"
                :error-messages="pesanField('password')"
                @click:append-inner="sandiTerlihat = !sandiTerlihat"
              />
              <VBtn
                type="submit"
                color="primary"
                block
                size="large"
                prepend-icon="bx-log-in-circle"
                class="mt-6"
                :loading="sedangKirim"
              >
                Masuk
              </VBtn>
              <p class="text-caption text-medium-emphasis text-center mt-6 mb-0">
                Akun aplikasi bersifat tunggal dan dibuat saat pendaftaran awal.
              </p>
            </template>

            <template v-else>
              <h2 class="judul-bagian text-subtitle-1 font-weight-semibold mb-4">1. Akun aplikasi</h2>
              <VRow>
                <VCol
                  v-for="field in fieldAkun"
                  :key="field.key"
                  cols="12"
                  sm="6"
                >
                  <VTextField
                    v-model="akun[field.key]"
                    :label="field.label + (field.wajib ? ' *' : '')"
                    :type="field.jenis || 'text'"
                    autocomplete="off"
                    :error-messages="pesanField(field.key)"
                  />
                </VCol>
              </VRow>

              <VDivider class="my-6" />

              <h2 class="judul-bagian text-subtitle-1 font-weight-semibold mb-4">2. Data sekolah</h2>
              <VRow>
                <VCol
                  v-for="field in fieldSekolah"
                  :key="field.key"
                  cols="12"
                  sm="6"
                >
                  <VTextarea
                    v-if="field.area"
                    v-model="sekolahBaru[field.key]"
                    :label="field.label"
                    rows="2"
                    auto-grow
                    :error-messages="pesanField(field.key)"
                  />
                  <VTextField
                    v-else
                    v-model="sekolahBaru[field.key]"
                    :label="field.label + (field.wajib ? ' *' : '')"
                    :type="field.jenis || 'text'"
                    autocomplete="off"
                    :error-messages="pesanField(field.key)"
                  />
                </VCol>
              </VRow>

              <p class="text-caption text-medium-emphasis mt-4 mb-0">
                Logo dan stempel dapat dilengkapi kemudian di halaman Pengaturan Sekolah.
              </p>

              <VBtn
                type="submit"
                color="primary"
                block
                size="large"
                prepend-icon="bx-user-plus"
                class="mt-6"
                :loading="sedangKirim"
              >
                Daftar &amp; masuk
              </VBtn>
            </template>
          </form>
        </VCardText>
      </VCard>

      <p class="teks-footer text-center text-caption mt-6 mb-0">
        SPPD Sekolah · Surat Tugas, SPPD, dan Laporan Perjalanan Dinas
      </p>
    </div>
  </div>
</template>

<style lang="scss" scoped>
.login-kontainer {
  max-inline-size: 460px;
}

.login-kontainer--lebar {
  max-inline-size: 900px;
}

.login-kartu {
  border-radius: 1rem !important;
}

.login-mark {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  inline-size: 3.5rem;
  block-size: 3.5rem;
  border-radius: 1rem;
  background: rgb(var(--v-theme-primary));
  box-shadow: 0 6px 16px rgba(var(--v-theme-primary), 0.28);
  color: #fff;
}

.judul-bagian {
  border-inline-start: 3px solid rgb(var(--v-theme-primary));
  padding-inline-start: 0.75rem;
}

.teks-footer {
  color: rgba(var(--v-theme-on-surface), 0.55);
  letter-spacing: 0.2px;
}
</style>
