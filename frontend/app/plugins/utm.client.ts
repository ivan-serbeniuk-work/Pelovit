// Ловить UTM-мітки з адреси першого заходу й кожного наступного переходу.
export default defineNuxtPlugin(() => {
  const router = useRouter()

  captureUtm(useRoute().query)
  router.afterEach((to) => captureUtm(to.query))
})
