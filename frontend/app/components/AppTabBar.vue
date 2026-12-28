<script setup lang="ts">
import { useCartStore } from '~/stores/cart'
import { useWishlistStore } from '~/stores/wishlist'

// Нижня панель вкладок застосунку. На картці товару її місце займає
// панель покупки, тому там панель ховається.
const route = useRoute()
const cart = useCartStore()
const wishlist = useWishlistStore()

const tabs = [
  { to: '/', label: 'Головна', icon: 'home' },
  { to: '/catalog', label: 'Каталог', icon: 'grid' },
  { to: '/wishlist', label: 'Обране', icon: 'heart' },
  { to: '/cart', label: 'Кошик', icon: 'bag' },
  { to: '/account', label: 'Профіль', icon: 'user' },
]

const hidden = computed(() => route.path.startsWith('/product/'))

function isActive(to: string) {
  if (to === '/') return route.path === '/'
  if (to === '/cart') return route.path.startsWith('/cart') || route.path.startsWith('/order')
  if (to === '/account') {
    return !['/catalog', '/wishlist', '/cart', '/order', '/product'].some(p => route.path.startsWith(p)) && route.path !== '/'
  }
  return route.path.startsWith(to)
}

// Коли відкрита клавіатура, WebView стискається, і прилиплі знизу панелі
// стрибають над нею, з'їдаючи місце. Клас kb-open ховає їх (див. _app.scss).
onMounted(() => {
  const vv = window.visualViewport
  if (!vv) return

  let full = vv.height
  const onResize = () => {
    full = Math.max(full, vv.height)
    document.documentElement.classList.toggle('kb-open', vv.height < full - 150)
  }

  vv.addEventListener('resize', onResize)
  onBeforeUnmount(() => vv.removeEventListener('resize', onResize))
})

function badge(icon: string) {
  if (icon === 'bag') return cart.count
  if (icon === 'heart') return wishlist.count
  return 0
}
</script>

<template>
  <nav v-if="!hidden" class="app-tabbar" aria-label="Розділи">
    <NuxtLink
      v-for="tab in tabs"
      :key="tab.to"
      :to="tab.to"
      class="app-tabbar__item"
      :class="{ 'is-active': isActive(tab.to) }"
      :aria-current="isActive(tab.to) ? 'page' : undefined"
    >
      <span class="app-tabbar__icon">
        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <template v-if="tab.icon === 'home'"><path d="M3 11.5 12 4l9 7.5"/><path d="M5.5 10v9a1 1 0 0 0 1 1h11a1 1 0 0 0 1-1v-9"/><path d="M10 20v-5h4v5"/></template>
          <template v-else-if="tab.icon === 'grid'"><rect x="3.5" y="3.5" width="7" height="7" rx="1.8"/><rect x="13.5" y="3.5" width="7" height="7" rx="1.8"/><rect x="3.5" y="13.5" width="7" height="7" rx="1.8"/><rect x="13.5" y="13.5" width="7" height="7" rx="1.8"/></template>
          <template v-else-if="tab.icon === 'heart'"><path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.29 1.5 4.04 3 5.5l7 7Z"/></template>
          <template v-else-if="tab.icon === 'bag'"><path d="M6.3 8h11.4a2 2 0 0 1 2 2.3l-1.3 8.2A3 3 0 0 1 15.4 21H8.6a3 3 0 0 1-3-2.5L4.3 10.3A2 2 0 0 1 6.3 8Z"/><path d="M9 11V6a3 3 0 0 1 6 0v5"/></template>
          <template v-else><circle cx="12" cy="8" r="4"/><path d="M4.5 20.5a7.5 7.5 0 0 1 15 0"/></template>
        </svg>
        <ClientOnly>
          <span v-if="badge(tab.icon) > 0" :key="badge(tab.icon)" class="app-tabbar__badge">{{ badge(tab.icon) }}</span>
        </ClientOnly>
      </span>
      <span class="app-tabbar__label">{{ tab.label }}</span>
    </NuxtLink>
  </nav>
</template>

<style scoped>
.app-tabbar {
  position: fixed;
  left: 0;
  right: 0;
  bottom: 0;
  z-index: 1040;
  display: flex;
  padding: 6px 4px calc(6px + env(safe-area-inset-bottom, 0px));
  background: var(--surface);
  border-top: 1px solid var(--border);
  box-shadow: 0 -6px 24px rgba(66, 41, 40, .06);
  view-transition-name: app-tabbar;
}
.app-tabbar__item {
  flex: 1;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 2px;
  padding: 2px 0;
  color: var(--text-subtle);
  text-decoration: none;
  -webkit-tap-highlight-color: transparent;
}
.app-tabbar__icon {
  position: relative;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 56px;
  height: 30px;
  border-radius: 9999px;
  transition: background-color .2s ease, transform .15s ease;
}
.app-tabbar__item:active .app-tabbar__icon { transform: scale(.92); }
.app-tabbar__label {
  font-size: .7rem;
  font-weight: 500;
  line-height: 1.2;
}
.app-tabbar__item.is-active { color: var(--brand-700); }
.app-tabbar__item.is-active .app-tabbar__icon { background: var(--surface-tint); }
.app-tabbar__item.is-active .app-tabbar__label { font-weight: 600; }
.app-tabbar__badge {
  position: absolute;
  top: -3px;
  right: 6px;
  min-width: 18px;
  height: 18px;
  padding: 0 5px;
  border-radius: 9999px;
  background: var(--brand-700);
  color: var(--surface);
  font-size: .68rem;
  font-weight: 600;
  line-height: 18px;
  text-align: center;
  animation: app-badge-pop .35s ease;
}
@keyframes app-badge-pop {
  0% { transform: scale(.4); }
  60% { transform: scale(1.25); }
  100% { transform: scale(1); }
}
</style>
