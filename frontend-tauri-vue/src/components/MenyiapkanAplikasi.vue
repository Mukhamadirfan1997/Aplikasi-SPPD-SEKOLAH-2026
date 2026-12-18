<script setup>
import { onMounted, ref } from 'vue'
import { adalahTauri, panggilTauri } from '@/utils/tauri'

const siap = ref(!adalahTauri())
const pesan = ref('Menyalakan server aplikasi...')
const galat = ref('')
const alamat = ref('')
const mencoba = ref(false)

let percobaan = 0

function tunggu(ms) {
  return new Promise(resolve => setTimeout(resolve, ms))
}

async function periksa() {
  mencoba.value = true
  galat.value = ''
  pesan.value = 'Menyalakan server aplikasi...'
  percobaan = 0

  try {
    let info = null
    try {
      info = await panggilTauri('status_server')
    }
    catch (gagal) {
      throw new Error(gagal?.message || 'Perintah server tidak dapat dijalankan.')
    }

    if (!info?.port)
      throw new Error('Server PHP belum melaporkan port yang dipakai.')

    alamat.value = `http://127.0.0.1:${info.port}`
    window.__SPPD_API_URL__ = `${alamat.value}/api`

    for (percobaan = 1; percobaan <= 120; percobaan++) {
      if (info.pesan)
        pesan.value = info.pesan
      else
        pesan.value = `Menyiapkan aplikasi... (percobaan ${percobaan})`

      try {
        const respon = await fetch(`${alamat.value}/api/ping`, { cache: 'no-store' })
        if (respon.ok) {
          siap.value = true
          return
        }
      }
      catch {
        // Server belum menerima koneksi; ulangi.
      }

      // Perbarui status dari sisi Rust secara berkala, bukan pada setiap ping.
      if (percobaan % 4 === 0) {
        try {
          const terbaru = await panggilTauri('status_server')
          if (terbaru) {
            info = terbaru
            if (terbaru.port) {
              alamat.value = `http://127.0.0.1:${terbaru.port}`
              window.__SPPD_API_URL__ = `${alamat.value}/api`
            }
          }
        }
        catch {
          // Abaikan; ping berikutnya tetap dicoba.
        }
      }

      await tunggu(250)
    }

    throw new Error('Server belum siap setelah 30 detik.')
  }
  catch (gagal) {
    galat.value = gagal?.message || String(gagal)
    pesan.value = 'Aplikasi gagal disiapkan.'
  }
  finally {
    mencoba.value = false
  }
}

async function bukaLog() {
  try {
    await panggilTauri('buka_folder_log')
  }
  catch {
    // Tidak fatal.
  }
}

onMounted(() => {
  if (!siap.value)
    periksa()
})
</script>

<template>
  <div
    v-if="siap"
    class="isi-aplikasi"
  >
    <slot />
  </div>

  <div
    v-else
    class="layar-siap d-flex align-center justify-center pa-6"
  >
    <VCard
      max-width="560"
      width="100%"
      class="text-center"
    >
      <VCardText class="pa-8">
        <div class="mark-siap mx-auto mb-5">
          <VIcon
            :icon="galat ? 'bx-error' : 'bx-file-blank'"
            size="34"
          />
        </div>
        <h1 class="text-h6 font-weight-bold mb-2">
          {{ galat ? 'Aplikasi belum dapat dijalankan' : 'Menyiapkan aplikasi...' }}
        </h1>
        <p
          v-if="!galat"
          class="text-body-2 text-medium-emphasis mb-4"
        >
          {{ pesan }}
        </p>

        <VProgressLinear
          v-if="!galat"
          indeterminate
          color="primary"
          rounded
          class="mb-4"
        />

        <VAlert
          v-if="galat"
          type="error"
          variant="tonal"
          class="text-start mb-4"
        >
          <p class="mb-2">
            Aplikasi belum bisa menyiapkan data. Biasanya karena komputer masih sibuk, alamat 8000
            sedang dipakai program lain, atau ruang penyimpanan hampir penuh.
          </p>
          <p class="mb-0">
            <strong>Keterangan untuk pemeriksa:</strong> {{ galat }}
          </p>
        </VAlert>

        <p
          v-if="alamat"
          class="text-caption text-medium-emphasis mb-4"
        >
          Alamat aplikasi: <code>{{ alamat }}</code>
        </p>

        <div class="d-flex flex-wrap justify-center gap-2">
          <VBtn
            color="primary"
            prepend-icon="bx-refresh"
            :loading="mencoba"
            @click="periksa"
          >
            Coba Lagi
          </VBtn>
          <VBtn
            v-if="galat"
            variant="tonal"
            prepend-icon="bx-folder-open"
            @click="bukaLog"
          >
            Buka Folder Log
          </VBtn>
        </div>
      </VCardText>
    </VCard>
  </div>
</template>

<style scoped>
.layar-siap {
  min-block-size: 100vh;
  background: rgb(var(--v-theme-background));
}

.mark-siap {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  inline-size: 4rem;
  block-size: 4rem;
  border-radius: 1rem;
  background: rgb(var(--v-theme-primary));
  color: rgb(var(--v-theme-on-primary));
}
</style>
