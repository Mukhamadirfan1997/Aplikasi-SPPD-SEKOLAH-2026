<script setup>
import { computed, ref } from 'vue'

const props = defineProps({
  pegawaiTersedia: { type: Array, default: () => [] },
  tujuan: { type: Array, default: () => [] },
  modelValue: { type: Array, default: () => [] },
})

const emit = defineEmits(['update:modelValue'])

const cari = ref('')

// Semua pegawai tetap ditampilkan agar surat lama dengan pegawai nonaktif bisa diubah.
const tersaring = computed(() => {
  const kata = cari.value.trim().toLowerCase()
  if (!kata) return props.pegawaiTersedia

  return props.pegawaiTersedia.filter(
    pegawai => pegawai.nama.toLowerCase().includes(kata)
      || String(pegawai.nip || '').includes(kata),
  )
})

const idTerpilih = computed(() => props.modelValue.map(item => item.id))

// Nilai pilihan tujuan memakai posisi baris (1-based) agar tujuan baru yang
// belum punya id tetap bisa dipilih.
const pilihanTujuan = computed(() => props.tujuan.map((item, indeks) => ({
  title: item.nama_tempat || `Tujuan ${indeks + 1}`,
  value: indeks + 1,
})))

function nilaiTujuan(item) {
  if (item?.tujuan_urutan) return item.tujuan_urutan
  if (!item?.surat_tugas_tujuan_id) return null
  const indeks = props.tujuan.findIndex(t => Number(t.id) === Number(item.surat_tugas_tujuan_id))
  return indeks >= 0 ? indeks + 1 : null
}

function terpilih(id) {
  return idTerpilih.value.includes(id)
}

function ganti(baru) {
  emit('update:modelValue', baru)
}

function pilih(pegawai) {
  if (terpilih(pegawai.id)) {
    ganti(props.modelValue.filter(item => item.id !== pegawai.id))
    return
  }

  ganti([...props.modelValue, {
    id: pegawai.id,
    tugas: pegawai.jabatan || '',
    tujuan_urutan: props.tujuan.length === 1 ? 1 : null,
    surat_tugas_tujuan_id: props.tujuan.length === 1 ? props.tujuan[0].id || null : null,
  }])
}

function hapus(id) {
  ganti(props.modelValue.filter(item => item.id !== id))
}

function ubahTugas(id, nilai) {
  ganti(props.modelValue.map(item => (item.id === id ? { ...item, tugas: nilai } : item)))
}

function ubahTujuan(item, nilai) {
  const indeks = Number(nilai) - 1
  const baris = props.tujuan[indeks]
  ganti(props.modelValue.map((isi) => {
    if (isi.id !== item.id) return isi
    return {
      ...isi,
      tujuan_urutan: nilai || null,
      surat_tugas_tujuan_id: baris?.id || null,
    }
  }))
}

function pindah(indeks, arah) {
  const baru = [...props.modelValue]
  const tujuan = indeks + arah
  if (tujuan < 0 || tujuan >= baru.length) return

  const sementara = baru[indeks]
  baru[indeks] = baru[tujuan]
  baru[tujuan] = sementara
  ganti(baru)
}

function namaPegawai(id) {
  return props.pegawaiTersedia.find(pegawai => pegawai.id === id)?.nama || 'Pegawai tidak ditemukan'
}
</script>

<template>
  <VRow>
    <!-- Daftar pegawai yang bisa dipilih -->
    <VCol
      cols="12"
      sm="6"
    >
      <VCard variant="outlined">
        <VCardText>
          <p class="text-subtitle-2 font-weight-semibold mb-3">
            Daftar pegawai
          </p>

          <VTextField
            v-model="cari"
            label="Cari nama atau NIP..."
            prepend-inner-icon="bx-search"
            density="compact"
            clearable
            hide-details
            class="mb-3"
          />

          <div class="daftar-gulir">
            <div
              v-for="pegawai in tersaring"
              :key="pegawai.id"
              class="pegawai-baris d-flex align-start gap-2 pa-2 rounded"
            >
              <VCheckbox
                :model-value="terpilih(pegawai.id)"
                :aria-label="`Pilih ${pegawai.nama}`"
                density="compact"
                color="primary"
                hide-details
                @update:model-value="pilih(pegawai)"
              />

              <div>
                <p class="text-body-2 font-weight-medium mb-0">
                  {{ pegawai.nama }}
                </p>
                <p class="text-caption text-medium-emphasis mb-0">
                  {{ pegawai.nip || 'Tanpa NIP' }} · {{ pegawai.jabatan || '-' }}
                  <span v-if="!pegawai.aktif"> · Nonaktif</span>
                </p>
              </div>
            </div>

            <p
              v-if="!tersaring.length"
              class="text-body-2 text-medium-emphasis text-center py-4 mb-0"
            >
              Tidak ada pegawai yang cocok.
            </p>
          </div>
        </VCardText>
      </VCard>
    </VCol>

    <!-- Pegawai yang ditugaskan beserta tugas dan tujuan khususnya -->
    <VCol
      cols="12"
      sm="6"
    >
      <VCard variant="outlined">
        <VCardText>
          <p class="text-subtitle-2 font-weight-semibold mb-3">
            Pegawai ditugaskan ({{ modelValue.length }})
          </p>

          <div class="daftar-gulir">
            <div
              v-for="(item, indeks) in modelValue"
              :key="item.id"
              class="item-terpilih pa-3 mb-3"
            >
              <div class="d-flex align-start justify-space-between gap-2 mb-2">
                <p class="text-body-2 font-weight-medium mb-0">
                  {{ namaPegawai(item.id) }}
                </p>

                <div class="d-flex align-center aksi-terpilih">
                  <VBtn
                    size="x-small"
                    variant="text"
                    :disabled="indeks === 0"
                    :aria-label="`Naikkan ${namaPegawai(item.id)}`"
                    @click="pindah(indeks, -1)"
                  >
                    <VIcon
                      icon="bx-up-arrow-alt"
                      size="18"
                    />
                  </VBtn>
                  <VBtn
                    size="x-small"
                    variant="text"
                    :disabled="indeks === modelValue.length - 1"
                    :aria-label="`Turunkan ${namaPegawai(item.id)}`"
                    @click="pindah(indeks, 1)"
                  >
                    <VIcon
                      icon="bx-down-arrow-alt"
                      size="18"
                    />
                  </VBtn>
                  <VBtn
                    size="x-small"
                    variant="text"
                    color="error"
                    @click="hapus(item.id)"
                  >
                    <VIcon
                      icon="bx-trash"
                      size="16"
                      class="me-1"
                    />
                    Hapus
                  </VBtn>
                </div>
              </div>

              <VTextField
                :model-value="item.tugas || ''"
                label="Tugas"
                placeholder="Contoh: Guru Kelas"
                density="compact"
                hide-details
                class="mb-2"
                @update:model-value="nilai => ubahTugas(item.id, nilai)"
              />

              <VSelect
                :model-value="nilaiTujuan(item)"
                :items="pilihanTujuan"
                label="Tempat tujuan *"
                placeholder="Pilih tujuan"
                density="compact"
                hide-details
                @update:model-value="nilai => ubahTujuan(item, nilai)"
              />
            </div>

            <p
              v-if="!modelValue.length"
              class="text-body-2 text-medium-emphasis text-center py-4 mb-0"
            >
              Pilih pegawai dari daftar di sebelah kiri.
            </p>
          </div>
        </VCardText>
      </VCard>
    </VCol>
  </VRow>
</template>

<style scoped>
.daftar-gulir {
  max-height: 18rem;
  overflow-y: auto;
}

.pegawai-baris:hover {
  background: rgba(var(--v-theme-on-surface), 0.04);
}

.item-terpilih {
  border: 1px solid rgba(var(--v-theme-on-surface), 0.12);
  border-radius: 4px;
  background: rgba(var(--v-theme-on-surface), 0.02);
}

.aksi-terpilih {
  flex-shrink: 0;
}
</style>
