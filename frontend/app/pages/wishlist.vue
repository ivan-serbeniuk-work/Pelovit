<script setup lang="ts">
import { useWishlistStore } from '~/stores/wishlist'

useHead({ title: 'Обране — PELOVIT' })

const wishlistStore = useWishlistStore()
</script>

<template>
<section class="py-5">
  <div class="container">
    <h1 class="mb-4">Обране</h1>
    <!-- Обране зберігається в localStorage — рендеримо лише на клієнті,
         інакше серверна розмітка розходиться з клієнтською. -->
    <ClientOnly>
      <template #fallback>
        <p class="text-muted">Завантаження…</p>
      </template>
      <div v-if="wishlistStore.items.length === 0" class="wishlist-empty">
        <svg width="56" height="56" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.29 1.5 4.04 3 5.5l7 7Z"/></svg>
        <p class="text-muted">У вас ще немає збережених товарів.<br>Натисніть на сердечко на картці — і товар з'явиться тут.</p>
        <NuxtLink to="/catalog" class="btn btn-brown px-5 py-3 rad-16">Перейти до каталогу</NuxtLink>
      </div>
      <div v-else class="row g-4">
        <div v-for="item in wishlistStore.items" :key="item.id" class="col-md-3 col-6">
          <ProductCard :product="item" />
        </div>
      </div>
    </ClientOnly>
  </div>
</section>
</template>

<style scoped>
.wishlist-empty {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 16px;
  padding: 48px 0;
  color: var(--brand-700);
  text-align: center;
}
.wishlist-empty p { margin: 0; }
</style>
