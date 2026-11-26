<script setup>
import { computed } from 'vue'
import { useRouter } from 'vue-router'
import { auth, keluar } from '@/stores/auth'

const router = useRouter()
const nama = computed(() => auth.pengguna?.nama || 'Pengguna')
const username = computed(() => auth.pengguna?.username || 'admin')
const inisial = computed(() => nama.value.trim().charAt(0).toUpperCase())

async function keluarAplikasi() {
  await keluar()
  router.push({ name: 'login' })
}
</script>

<template>
  <VBadge
    dot
    location="bottom right"
    offset-x="3"
    offset-y="3"
    color="success"
    bordered
  >
    <VAvatar
      class="cursor-pointer"
      color="primary"
      variant="tonal"
    >
      {{ inisial }}

      <!-- 👉 Menu akun -->
      <VMenu
        activator="parent"
        width="240"
        location="bottom end"
        offset="14px"
      >
        <VList>
          <VListItem>
            <template #prepend>
              <VAvatar
                color="primary"
                variant="tonal"
              >
                {{ inisial }}
              </VAvatar>
            </template>

            <VListItemTitle class="font-weight-semibold">
              {{ nama }}
            </VListItemTitle>
            <VListItemSubtitle>@{{ username }}</VListItemSubtitle>
          </VListItem>

          <VDivider class="my-2" />

          <VListItem
            link
            :to="{ name: 'pengaturan' }"
          >
            <template #prepend>
              <VIcon
                class="me-2"
                icon="bx-cog"
                size="22"
              />
            </template>
            <VListItemTitle>Pengaturan Sekolah</VListItemTitle>
          </VListItem>

          <VDivider class="my-2" />

          <VListItem
            link
            @click="keluarAplikasi"
          >
            <template #prepend>
              <VIcon
                class="me-2"
                icon="bx-log-out"
                size="22"
              />
            </template>
            <VListItemTitle>Keluar</VListItemTitle>
          </VListItem>
        </VList>
      </VMenu>
    </VAvatar>
  </VBadge>
</template>
