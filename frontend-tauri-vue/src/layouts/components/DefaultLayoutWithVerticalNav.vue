<script setup>
import { computed } from 'vue'
import { useRoute } from 'vue-router'
import NavItems from '@/layouts/components/NavItems.vue'
import VerticalNavLayout from '@layouts/components/VerticalNavLayout.vue'
import Footer from '@/layouts/components/Footer.vue'
import NavbarThemeSwitcher from '@/layouts/components/NavbarThemeSwitcher.vue'
import UserProfile from '@/layouts/components/UserProfile.vue'
import { sekolah } from '@/stores/sekolah'
import logoSppd from '@images/sppd-logo.svg?url'

const rute = useRoute()
const judulHalaman = computed(() => rute.meta.judul || 'Beranda')
const diBeranda = computed(() => rute.name === 'beranda')
</script>

<template>
  <VerticalNavLayout>
    <!-- 👉 Header atas -->
    <template #navbar="{ toggleVerticalOverlayNavActive }">
      <div class="d-flex h-100 align-center">
        <IconBtn
          class="ms-n3 d-lg-none"
          @click="toggleVerticalOverlayNavActive(true)"
        >
          <VIcon icon="bx-menu" />
        </IconBtn>

        <div class="d-flex flex-column justify-center ms-2 ms-lg-0">
          <span class="text-subtitle-2 font-weight-semibold">{{ judulHalaman }}</span>
          <div
            v-if="!diBeranda"
            class="d-none d-sm-flex align-center gap-1 text-caption text-medium-emphasis"
          >
            <span>Beranda</span>
            <VIcon icon="bx-chevron-right" size="12" />
            <span class="text-primary font-weight-medium">{{ judulHalaman }}</span>
          </div>
          <span
            v-else
            class="d-none d-sm-block text-caption text-medium-emphasis"
          >
            Sistem Informasi Perjalanan Dinas Sekolah
          </span>
        </div>

        <VSpacer />

        <NavbarThemeSwitcher class="me-1" />
        <UserProfile />
      </div>
    </template>

    <!-- 👉 Kop sidebar -->
    <template #vertical-nav-header="{ toggleIsOverlayNavActive }">
      <RouterLink
        to="/dashboard"
        class="app-logo app-title-wrapper logo-sppd"
      >
        <img
          class="logo-aplikasi"
          :src="logoSppd"
          alt="Logo SPPD Sekolah"
        >
        <span class="d-flex flex-column">
          <span class="app-logo-title judul-aplikasi">SPPD Sekolah</span>
          <span class="app-logo-subtitle">
            {{ sekolah.data?.nama_sekolah || 'Belum ada data sekolah' }}
          </span>
        </span>
      </RouterLink>

      <IconBtn
        class="d-block d-lg-none"
        @click="toggleIsOverlayNavActive(false)"
      >
        <VIcon icon="bx-x" />
      </IconBtn>
    </template>

    <template #vertical-nav-content>
      <NavItems />
    </template>

    <!-- 👉 Halaman -->
    <slot />

    <!-- 👉 Footer -->
    <template #footer>
      <Footer />
    </template>
  </VerticalNavLayout>
</template>

<style lang="scss" scoped>
.logo-aplikasi {
  display: block;
  inline-size: 2.25rem;
  block-size: 2.25rem;
  border-radius: 0.65rem;
}

// Aturan global Sneat memaksa .app-logo-title menjadi 28px lowercase.
// Kita timpa hanya pada kop aplikasi ini agar "SPPD Sekolah" tidak terpotong.
.logo-sppd {
  column-gap: 0.6rem !important;

  .judul-aplikasi {
    font-size: 1.0625rem !important;
    font-weight: 700 !important;
    letter-spacing: 0 !important;
    line-height: 1.35rem !important;
    text-transform: none !important;
    white-space: nowrap !important;

    // Satu-satunya aksen emas di kop: penanda kecil, bukan tombol.
    &::after {
      background: rgb(var(--v-theme-aksen));
      border-radius: 50%;
      content: '';
      display: inline-block;
      inline-size: 6px;
      block-size: 6px;
      margin-inline-start: 6px;
      vertical-align: middle;
    }
  }

  .app-logo-subtitle {
    max-inline-size: 13rem;
  }
}

.app-logo-subtitle {
  overflow: hidden;
  color: rgba(var(--v-theme-on-surface), 0.62);
  font-size: 0.72rem;
  line-height: 1rem;
  text-overflow: ellipsis;
  white-space: nowrap;
}
</style>
