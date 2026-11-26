import { createRouter, createWebHashHistory } from 'vue-router'
import { routes } from './routes'
import { pasangPenanganPerluLogin } from '@/services/api'
import { sudahMasuk } from '@/stores/auth'

// Hash history dipakai supaya aplikasi berjalan di Tauri dan di /app tanpa rewrite server.
const router = createRouter({
  history: createWebHashHistory(import.meta.env.BASE_URL),
  routes,
  scrollBehavior: () => ({ top: 0 }),
})

router.beforeEach((ke) => {
  if (ke.name !== 'login' && !sudahMasuk.value) {
    return { name: 'login' }
  }
  return true
})

// Navigasi memakai router, bukan window.location.hash, agar tidak terjadi
// tarik-ulur antara halaman Login dan Dashboard saat token kedaluwarsa.
pasangPenanganPerluLogin(() => {
  if (router.currentRoute.value.name !== 'login') {
    router.replace({ name: 'login' })
  }
})

export default function (app) {
  app.use(router)
}
export { router }
