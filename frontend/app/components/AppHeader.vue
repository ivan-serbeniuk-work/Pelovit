<script setup lang="ts">
import { useCartStore } from '~/stores/cart'

// Шапка лише для застосунку: замість гамбургера — стрілка «назад» і пошук,
// розділи живуть у нижній панелі вкладок.
defineEmits<{ search: [] }>()

const route = useRoute()
const router = useRouter()
const cart = useCartStore()

const TAB_ROOTS = ['/', '/catalog', '/wishlist', '/cart', '/account']
const isRoot = computed(() => TAB_ROOTS.includes(route.path.replace(/\/+$/, '') || '/'))

// На картці товару нижньої панелі немає, тож кошик переїжджає в шапку.
const showCart = computed(() => route.path.startsWith('/product/'))

function back() {
  // Якщо застосунок відкрився одразу на внутрішньому екрані (посилання
  // після оплати), історії немає — тоді ведемо на головну.
  if (window.history.state?.back) router.back()
  else router.push('/')
}
</script>

<template>
  <header class="app-header">
    <button v-if="!isRoot" type="button" class="app-header__btn" aria-label="Назад" @click="back">
      <svg width="24" height="24" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m15 18-6-6 6-6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
    </button>
    <NuxtLink to="/" class="app-header__brand brand-wordmark">PELOVIT</NuxtLink>
    <div class="app-header__side">
      <NuxtLink v-if="showCart" to="/cart" class="app-header__btn" aria-label="Кошик">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6.3 8h11.4a2 2 0 0 1 2 2.3l-1.3 8.2A3 3 0 0 1 15.4 21H8.6a3 3 0 0 1-3-2.5L4.3 10.3A2 2 0 0 1 6.3 8Z"/><path d="M9 11V6a3 3 0 0 1 6 0v5"/></svg>
        <span v-if="cart.count > 0" :key="cart.count" class="app-header__badge">{{ cart.count }}</span>
      </NuxtLink>
      <button type="button" class="app-header__btn" aria-label="Пошук" @click="$emit('search')">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="11" cy="11" r="7" stroke="currentColor" stroke-width="1.6"/><path d="M16.5 16.5 21 21" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg>
      </button>
    </div>
  </header>
</template>

<style scoped>
.app-header {
  position: sticky;
  top: 0;
  z-index: 1030;
  display: flex;
  align-items: center;
  height: 52px;
  padding: 0 4px;
  background: var(--surface);
  border-bottom: 1px solid var(--border);
  view-transition-name: app-header;
}
.app-header__side {
  display: flex;
  margin-left: auto;
}
.app-header__btn {
  position: relative;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 48px;
  height: 48px;
  border: 0;
  border-radius: 50%;
  background: transparent;
  color: var(--brand-700);
}
.app-header__btn:active { background: var(--surface-tint); }
.app-header__brand {
  position: absolute;
  left: 50%;
  transform: translateX(-50%);
  font-weight: 700;
  font-size: 1.15rem;
  letter-spacing: .14em;
  text-decoration: none;
}
.app-header__badge {
  position: absolute;
  top: 5px;
  right: 3px;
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
}
</style>
