<script setup lang="ts">
const { name, taxId, address, phones, email } = useSeller()
</script>

<template>
  <ul class="list-unstyled">
    <li class="mb-2">Продавець: {{ name || 'інтернет-магазин PELOVIT' }}</li>
    <li v-if="taxId" class="mb-2">Код ЄДРПОУ / РНОКПП: {{ taxId }}</li>
    <li v-if="address" class="mb-2">Адреса: {{ address }}</li>
    <li v-if="phones.length" class="mb-2">
      Телефон:
      <template v-for="(phone, i) in phones" :key="phone">
        <a :href="telHref(phone)" class="text-dark text-nowrap">{{ phone }}</a><span v-if="i < phones.length - 1">, </span>
      </template>
    </li>
    <li v-if="email">
      E-mail: <a :href="`mailto:${email}`" class="text-dark">{{ email }}</a>
    </li>
  </ul>
</template>
