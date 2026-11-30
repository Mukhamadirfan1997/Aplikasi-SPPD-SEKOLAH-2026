<script setup>
import { computed, ref, watch } from 'vue'
import { unduhBerkas } from '@/services/api'

const props = defineProps({
  modelValue: { type: Boolean, default: false },
  suratId: { type: [Number, String], default: null },
  nomor: { type: String, default: '' },
  pilihanAwal: { type: Array, default: () => [] },
  jumlahSppd: { type: Number, default: 0 },
  adaLaporan: { type: Boolean, default: false },
})

const emit = defineEmits(['update:modelValue', 'berhasil'])

const pilihan = ref([])
const format = ref('pdf')
const sedangUnduh = ref(false)
const pesanError = ref('')

const daftarDokumen = computed(() => [
  { nilai: 'surat_tugas', label: 'Surat Tugas', tersedia: true },
  { nilai: 'sppd', label: `SPPD (${props.jumlahSppd})`, tersedia: props.jumlahSppd > 0 },
  { nilai: 'laporan', label: 'Laporan', tersedia: props.adaLaporan },
])

watch(() => props.modelValue, (dibuka) => {
  if (!dibuka) return
  pilihan.value = props.pilihanAwal.length
    ? [...props.pilihanAwal]
    : daftarDokumen.value.filter((dokumen) => dokumen.tersedia).map((dokumen) => dokumen.nilai)
  format.value = 'pdf'
  pesanError.value = ''
})

function tutup() {
  emit('update:modelValue', false)
}

async function unduh() {
  if (!pilihan.value.length) {
    pesanError.value = 'Pilih minimal satu dokumen.'
    return
  }

  sedangUnduh.value = true
  pesanError.value = ''

  try {
    const dokumen = encodeURIComponent(pilihan.value.join(','))
    const tersimpan = await unduhBerkas(`/surat-tugas/${props.suratId}/ekspor/${format.value}?dokumen=${dokumen}`)
    if (!tersimpan) return

    emit('berhasil', `Berkas ${format.value.toUpperCase()} berhasil disimpan.`)
    tutup()
  } catch (gagal) {
    pesanError.value = gagal.pesan || 'Gagal mengunduh berkas.'
  } finally {
    sedangUnduh.value = false
  }
}
</script>

<template>
  <VDialog
    :model-value="modelValue"
    max-width="520"
    persistent
    @update:model-value="emit('update:modelValue', $event)"
  >
    <VCard>
      <VCardTitle class="d-flex align-center gap-2">
        <VIcon icon="bx-download" />
        Ekspor Dokumen
      </VCardTitle>
      <VCardSubtitle v-if="nomor">
        {{ nomor }}
      </VCardSubtitle>
      <VDivider />

      <VCardText>
        <p class="text-body-2 text-medium-emphasis mb-3">
          Pilih dokumen yang akan dimasukkan ke dalam satu berkas.
        </p>

        <VCheckbox
          v-for="dokumen in daftarDokumen"
          :key="dokumen.nilai"
          v-model="pilihan"
          :value="dokumen.nilai"
          :label="dokumen.label"
          :disabled="!dokumen.tersedia"
          density="compact"
          hide-details
          class="mb-1"
        />

        <VDivider class="my-4" />

        <p class="text-subtitle-2 font-weight-semibold mb-2">Format berkas</p>
        <VRadioGroup
          v-model="format"
          inline
          hide-details
        >
          <VRadio
            value="pdf"
            label="PDF (F4 215 × 330 mm)"
          />
          <VRadio
            value="docx"
            label="Word (.docx)"
          />
        </VRadioGroup>

        <VAlert
          type="info"
          variant="tonal"
          density="compact"
          class="mt-4"
          text="Hasil Word dapat sedikit berbeda dari pratinjau cetak dan bisa disesuaikan manual."
        />

        <VAlert
          v-if="pesanError"
          type="error"
          variant="tonal"
          density="compact"
          class="mt-3"
        >
          {{ pesanError }}
        </VAlert>
      </VCardText>

      <VCardActions>
        <VSpacer />
        <VBtn
          variant="text"
          @click="tutup"
        >
          Batal
        </VBtn>
        <VBtn
          color="primary"
          prepend-icon="bx-download"
          :loading="sedangUnduh"
          :disabled="!pilihan.length"
          @click="unduh"
        >
          Unduh
        </VBtn>
      </VCardActions>
    </VCard>
  </VDialog>
</template>
