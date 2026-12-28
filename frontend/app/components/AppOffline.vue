<script setup lang="ts">
// Екран «немає зв'язку» для застосунку: без нього сторінки мовчки
// лишались порожніми, коли бекенд або мережа недоступні.
const props = defineProps<{ failed?: boolean }>()

const config = useRuntimeConfig()
const route = useRoute()

const offline = ref(false)
const retrying = ref(false)

// navigator.onLine у WebView Capacitor завжди true, тому зв'язок перевіряємо
// справжнім запитом до API: відповіді немає взагалі — значить, мережі немає.
async function ping(): Promise<boolean> {
  try {
    await $fetch(`${config.public.apiBase}/settings`, { timeout: 6000, cache: 'no-store' })
    return true
  } catch (e: any) {
    // Сервер відповів помилкою — зв'язок є, це не «офлайн».
    return Boolean(e?.response)
  }
}

let checking = false

async function check() {
  if (checking) return
  checking = true

  try {
    let ok = await ping()

    // Одна невдача ще не «офлайн»: на слабкому зв'язку запит міг просто
    // не встигнути. Екран показуємо лише після другої поспіль.
    if (!ok && !visible.value) {
      await new Promise(resolve => setTimeout(resolve, 1500))
      ok = await ping()
    }

    // Зв'язок повернувся: сторінка під екраном могла завантажитися порожньою,
    // тому перезапускаємо застосунок на тому ж екрані.
    if (ok && visible.value) {
      retrying.value = true
      reloadNuxtApp({ force: true })
      return
    }

    offline.value = !ok
  } finally {
    checking = false
  }
}

function onVisible() {
  if (document.visibilityState === 'visible') check()
}

onMounted(() => {
  window.addEventListener('online', check)
  window.addEventListener('offline', check)
  document.addEventListener('visibilitychange', onVisible)
})

onBeforeUnmount(() => {
  window.removeEventListener('online', check)
  window.removeEventListener('offline', check)
  document.removeEventListener('visibilitychange', onVisible)
})

// Кожен перехід між екранами — привід перевірити зв'язок.
watch(() => route.fullPath, check)

const visible = computed(() => offline.value || Boolean(props.failed))

// Поки екран видно, самі перевіряємо зв'язок кожні кілька секунд —
// щойно мережа з'явиться, застосунок повернеться без натискань.
let timer: ReturnType<typeof setInterval> | null = null

watch(visible, (shown) => {
  if (timer) clearInterval(timer)
  timer = shown && import.meta.client ? setInterval(check, 4000) : null
}, { immediate: true })

onBeforeUnmount(() => { if (timer) clearInterval(timer) })

async function retry() {
  retrying.value = true
  await check()
  // Якщо зв'язку досі немає, check() нічого не перезапустив — вертаємо кнопку.
  if (offline.value || props.failed) retrying.value = false
}
</script>

<template>
  <div v-if="visible" class="app-offline" role="alert">
    <span class="brand-wordmark app-offline__brand">PELOVIT</span>
    <svg width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 8.8a15 15 0 0 1 5-3"/><path d="M11 4.6a15 15 0 0 1 11 4.2"/><path d="M5.5 12.5a10 10 0 0 1 4-2.4"/><path d="M14.5 10.2a10 10 0 0 1 4 2.3"/><path d="M9 16a5 5 0 0 1 6 0"/><circle cx="12" cy="19.5" r=".8" fill="currentColor"/><path d="m3 3 18 18"/></svg>
    <h2>Немає з'єднання</h2>
    <p>Перевірте інтернет і спробуйте ще раз — каталог і кошик нікуди не зникнуть.</p>
    <button type="button" class="app-offline__btn" :disabled="retrying" @click="retry">
      {{ retrying ? 'Перевіряємо…' : 'Спробувати ще раз' }}
    </button>
  </div>
</template>

<style scoped>
.app-offline {
  position: fixed;
  inset: 0;
  z-index: 2000;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 12px;
  padding: 32px;
  background: var(--surface-raised);
  color: var(--brand-700);
  text-align: center;
}
.app-offline__brand {
  position: absolute;
  top: 28px;
  font-weight: 700;
  letter-spacing: .14em;
}
.app-offline h2 { margin: 8px 0 0; font-size: 1.5rem; font-weight: 700; }
.app-offline p { max-width: 300px; margin: 0; color: var(--text-muted); }
.app-offline__btn {
  margin-top: 12px;
  padding: 14px 28px;
  border: 0;
  border-radius: 16px;
  background: var(--brand-700);
  color: var(--surface);
  font-weight: 600;
}
.app-offline__btn:disabled { opacity: .6; }
</style>
