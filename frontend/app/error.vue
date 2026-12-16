<script setup lang="ts">
import type { NuxtError } from '#app'

const props = defineProps<{ error: NuxtError }>()

// Без цього файлу Nuxt показував свою стандартну сторінку — англійською
// і без жодного шляху до каталогу.
const notFound = computed(() => (props.error.statusCode ?? props.error.status) === 404)

useHead({ title: () => (notFound.value ? 'Сторінку не знайдено — PELOVIT' : 'Помилка — PELOVIT') })

const leave = (path: string) => clearError({ redirect: path })
</script>

<template>
  <main class="error-page">
    <NuxtLink to="/" class="error-page__brand brand-wordmark" @click.prevent="leave('/')">PELOVIT</NuxtLink>
    <p class="error-page__code">{{ notFound ? 404 : 'Ой' }}</p>
    <h1>{{ notFound ? 'Сторінку не знайдено' : 'Щось пішло не так' }}</h1>
    <p class="error-page__text">
      {{ notFound
        ? 'Можливо, її перенесли або в адресі є помилка. Подивіться каталог — усі товари там.'
        : 'Спробуйте оновити сторінку за хвилину.' }}
    </p>
    <div class="error-page__actions">
      <button type="button" class="btn btn-brown rad-16" @click="leave('/catalog')">До каталогу</button>
      <button type="button" class="btn btn-outline-dark rad-16" @click="leave('/')">На головну</button>
    </div>
  </main>
</template>
