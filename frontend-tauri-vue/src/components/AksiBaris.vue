<script setup>
import { computed, nextTick, ref, watch } from 'vue'

/*
 * Baris aksi bersama untuk semua halaman daftar.
 * Aksi utama tampil sebagai tombol ikon; aksi lain masuk menu titik tiga.
 * Aksi berbahaya selalu lewat dialog konfirmasi sebelum emit.
 */
const props = defineProps({
  aksiUtama: {
    type: Array,
    default: () => [],
  },
  aksiMenu: {
    type: Array,
    default: () => [],
  },
  namaData: {
    type: [String, Number],
    default: '',
  },
  dampakHapus: {
    type: String,
    default: '',
  },
  lebar: {
    type: Number,
    default: 160,
  },
})

const emit = defineEmits(['aksi'])

const namaTampil = computed(() => props.namaData?.trim() || 'data ini')

const dialogKonfirmasi = ref(false)
const tombolBatal = ref(null)
const aksiTertunda = ref(null)

// Aksi berbahaya selalu berada paling bawah, dipisah dengan garis.
const daftarMenu = computed(() => {
  const biasa = props.aksiMenu.filter(item => !item.bahaya)
  const bahaya = props.aksiMenu.filter(item => item.bahaya)
  return [...biasa, ...bahaya].map((item, indeks) => ({
    ...item,
    pemisahSebelum: indeks > 0 && (item.pemisahSebelum || item.bahaya),
  }))
})

function teksPetunjuk(item) {
  return item.alasanNonaktif || item.label
}

function pilih(item) {
  if (item.nonaktif) return
  if (item.bahaya) {
    aksiTertunda.value = item
    dialogKonfirmasi.value = true
    return
  }
  emit('aksi', item.kunci)
}

function konfirmasiHapus() {
  const kunci = aksiTertunda.value?.kunci
  dialogKonfirmasi.value = false
  aksiTertunda.value = null
  if (kunci) emit('aksi', kunci)
}

watch(dialogKonfirmasi, async nilai => {
  if (!nilai) return
  await nextTick()
  tombolBatal.value?.$el?.focus()
})
</script>

<template>
  <div
    class="kolom-aksi d-flex align-center justify-end"
    :style="{ width: `${lebar}px` }"
  >
    <VTooltip
      v-for="item in aksiUtama"
      :key="item.kunci"
      :text="teksPetunjuk(item)"
      location="top"
    >
      <template #activator="{ props: propsActivator }">
        <span v-bind="propsActivator">
          <VBtn
            class="tombol-aksi"
            icon
            variant="text"
            size="small"
            :color="item.bahaya ? 'error' : 'primary'"
            :disabled="item.nonaktif"
            :aria-label="teksPetunjuk(item)"
            @click="pilih(item)"
          >
            <VIcon :icon="item.ikon" size="18" />
          </VBtn>
        </span>
      </template>
    </VTooltip>

    <VMenu location="bottom end">
      <template #activator="{ props: propsActivator }">
        <VBtn
          v-bind="propsActivator"
          class="tombol-aksi"
          icon
          variant="text"
          size="small"
          color="primary"
          aria-label="Aksi lainnya"
        >
          <VIcon icon="bx-dots-vertical-rounded" size="18" />
        </VBtn>
      </template>

      <VList density="compact" min-width="210">
        <template
          v-for="item in daftarMenu"
          :key="item.kunci"
        >
          <VDivider v-if="item.pemisahSebelum" />
          <VTooltip
            :text="teksPetunjuk(item)"
            location="left"
          >
            <template #activator="{ props: propsActivator }">
              <VListItem
                v-bind="propsActivator"
                :disabled="item.nonaktif"
                :class="item.bahaya ? 'text-error' : ''"
                @click="pilih(item)"
              >
                <template #prepend>
                  <VIcon
                    :icon="item.ikon"
                    :color="item.bahaya ? 'error' : undefined"
                    size="18"
                  />
                </template>
                <VListItemTitle>{{ item.label }}</VListItemTitle>
              </VListItem>
            </template>
          </VTooltip>
        </template>
      </VList>
    </VMenu>
  </div>

  <VDialog
    v-model="dialogKonfirmasi"
    max-width="480"
  >
    <VCard>
      <VCardTitle class="text-error">
        Hapus {{ namaTampil }}?
      </VCardTitle>
      <VCardText>
        <p class="mb-2">
          Data <strong>{{ namaTampil }}</strong> akan dihapus secara permanen.
        </p>
        <p
          v-if="dampakHapus"
          class="text-body-2 mb-2"
        >
          {{ dampakHapus }}
        </p>
        <p class="text-caption text-medium-emphasis mb-0">
          Tindakan ini tidak dapat dibatalkan.
        </p>
      </VCardText>
      <VCardActions>
        <VSpacer />
        <VBtn
          ref="tombolBatal"
          variant="text"
          @click="dialogKonfirmasi = false"
        >
          Batal
        </VBtn>
        <VBtn
          color="error"
          variant="flat"
          @click="konfirmasiHapus"
        >
          Hapus
        </VBtn>
      </VCardActions>
    </VCard>
  </VDialog>
</template>

<style scoped>
.kolom-aksi {
  flex-wrap: nowrap;
  white-space: nowrap;
}

.tombol-aksi {
  min-width: 36px !important;
  min-height: 36px !important;
}
</style>
