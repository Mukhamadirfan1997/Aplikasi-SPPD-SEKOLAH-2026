<script setup>
import { reactive, watch } from 'vue'

const props = defineProps({
  pegawai: { type: Object, default: null },
  kesalahan: { type: Object, default: () => ({}) },
})

const emit = defineEmits(['simpan', 'batal'])

const form = reactive({
  nama: '',
  nip: '',
  pangkat_golongan: '',
  jabatan: '',
  gaji_pokok: '',
  tingkat_biaya: '',
  aktif: true,
})

watch(
  () => props.pegawai,
  data => {
    Object.keys(form).forEach(kunci => {
      form[kunci] = data?.[kunci] ?? (kunci === 'aktif' ? true : '')
    })
  },
  { immediate: true },
)

// Ambil pesan validasi pertama untuk kolom tertentu.
const pesanField = kunci => props.kesalahan?.[kunci]?.[0] || ''

function kirim() {
  emit('simpan', { ...form })
}
</script>

<template>
  <form @submit.prevent="kirim">
    <VRow>
      <VCol cols="12">
        <VTextField
          v-model="form.nama"
          label="Nama pegawai *"
          placeholder="Nama lengkap beserta gelar"
          :error-messages="pesanField('nama')"
        />
      </VCol>

      <VCol
        cols="12"
        sm="6"
      >
        <VTextField
          v-model="form.nip"
          label="NIP"
          placeholder="18 digit NIP"
          :error-messages="pesanField('nip')"
        />
      </VCol>

      <VCol
        cols="12"
        sm="6"
      >
        <VTextField
          v-model="form.pangkat_golongan"
          label="Pangkat / golongan"
          placeholder="Penata Muda Tk. I, III/b"
          :error-messages="pesanField('pangkat_golongan')"
        />
      </VCol>

      <VCol
        cols="12"
        sm="6"
      >
        <VTextField
          v-model="form.jabatan"
          label="Jabatan"
          placeholder="Guru"
          :error-messages="pesanField('jabatan')"
        />
      </VCol>

      <VCol
        cols="12"
        sm="6"
      >
        <VTextField
          v-model="form.gaji_pokok"
          label="Gaji pokok"
          type="number"
          min="0"
          step="0.01"
          :error-messages="pesanField('gaji_pokok')"
        />
      </VCol>

      <VCol
        cols="12"
        sm="6"
      >
        <VTextField
          v-model="form.tingkat_biaya"
          label="Tingkat biaya"
          placeholder="III"
          :error-messages="pesanField('tingkat_biaya')"
        />
      </VCol>

      <VCol cols="12">
        <VCheckbox
          v-model="form.aktif"
          label="Pegawai aktif"
        />
      </VCol>
    </VRow>

    <div class="d-flex flex-wrap justify-end gap-2 mt-2">
      <VBtn
        variant="tonal"
        type="button"
        @click="emit('batal')"
      >
        Batal
      </VBtn>
      <VBtn type="submit">
        Simpan
      </VBtn>
    </div>
  </form>
</template>
