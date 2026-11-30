<script setup>
import VerticalNavSectionTitle from '@/@layouts/components/VerticalNavSectionTitle.vue'
import VerticalNavLink from '@layouts/components/VerticalNavLink.vue'
</script>

<template>
  <!-- 👉 Menu utama aplikasi SPPD -->
  <VerticalNavSectionTitle
    :item="{
      heading: 'Menu Utama',
    }"
  />
  <VerticalNavLink
    :item="{
      title: 'Beranda',
      icon: 'bx-home-smile',
      to: '/dashboard',
    }"
  />
  <VerticalNavLink
    :item="{
      title: 'Pegawai',
      icon: 'bx-group',
      to: '/pegawai',
    }"
  />
  <VerticalNavLink
    :item="{
      title: 'Tempat Tujuan',
      icon: 'bx-map',
      to: '/tujuan',
    }"
  />
  <VerticalNavLink
    :item="{
      title: 'Surat Tugas',
      icon: 'bx-file',
      to: '/surat-tugas',
    }"
  />
  <VerticalNavLink
    :item="{
      title: 'SPPD',
      icon: 'bx-trip',
      to: '/sppd',
    }"
  />
  <VerticalNavLink
    :item="{
      title: 'Laporan',
      icon: 'bx-detail',
      to: '/laporan',
    }"
  />

  <VerticalNavSectionTitle
    :item="{
      heading: 'Sistem',
    }"
  />
  <VerticalNavLink
    :item="{
      title: 'Pengaturan Sekolah',
      icon: 'bx-cog',
      to: '/pengaturan',
    }"
  />
  <VerticalNavLink
    :item="{
      title: 'Cadangan Data',
      icon: 'bx-archive',
      to: '/cadangan',
    }"
  />
</template>
