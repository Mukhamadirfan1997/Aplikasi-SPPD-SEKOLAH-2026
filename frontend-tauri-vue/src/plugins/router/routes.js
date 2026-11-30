export const routes = [
  { path: '/', redirect: '/dashboard' },
  {
    path: '/',
    component: () => import('@/layouts/default.vue'),
    children: [
      { path: 'dashboard', name: 'beranda', meta: { judul: 'Beranda' }, component: () => import('@/pages/dashboard.vue') },
      { path: 'pegawai', name: 'pegawai', meta: { judul: 'Pegawai' }, component: () => import('@/pages/pegawai.vue') },
      { path: 'tujuan', name: 'tujuan', meta: { judul: 'Tempat Tujuan' }, component: () => import('@/pages/tujuan.vue') },
      { path: 'surat-tugas', name: 'surat-tugas', meta: { judul: 'Surat Tugas' }, component: () => import('@/pages/surat-tugas.vue') },
      { path: 'sppd', name: 'sppd', meta: { judul: 'SPPD' }, component: () => import('@/pages/sppd.vue') },
      { path: 'laporan', name: 'laporan', meta: { judul: 'Laporan Perjalanan' }, component: () => import('@/pages/laporan.vue') },
      { path: 'pengaturan', name: 'pengaturan', meta: { judul: 'Pengaturan Sekolah' }, component: () => import('@/pages/pengaturan.vue') },
      { path: 'cadangan', name: 'cadangan', meta: { judul: 'Cadangan Data' }, component: () => import('@/pages/cadangan.vue') },
    ],
  },
  {
    path: '/',
    component: () => import('@/layouts/blank.vue'),
    children: [
      { path: 'login', name: 'login', meta: { judul: 'Masuk' }, component: () => import('@/pages/login.vue') },
      { path: '/:pathMatch(.*)*', redirect: '/dashboard' },
    ],
  },
]
