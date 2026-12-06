<script setup lang="ts">
/**
 * Панель фільтрів каталогу. Одна й та сама розмітка рендериться двічі:
 * як сайдбар на десктопі та як offcanvas на мобільному, — тож логіка
 * живе тут, а не дублюється на сторінці.
 */
const props = defineProps<{
  categories: any[]
  brands: string[]
  /** Панель рендериться двічі — префікс тримає id унікальними в межах сторінки. */
  idPrefix: string
}>()

const uid = (name: string) => `${props.idPrefix}-${name}`

const route = useRoute()
const router = useRouter()

// Категорія переїхала в шлях (/catalog/<slug>), решта фільтрів лишилась у query.
const selectedCategory = computed(() => (route.params.category as string) ?? '')
const selectedBrand = computed(() => (route.query.brand as string) ?? '')

// Бренд у каталозі поки один — фільтр, який нічого не відсіює, лише шумить.
const showBrands = computed(() => props.brands.length > 1)

const hasFilters = computed(() => ['category', 'brand', 'sort', 'min_price', 'max_price', 'q']
  .some(key => Boolean(route.query[key])))

function pushQuery(patch: Record<string, any>) {
  router.push({ query: { ...route.query, ...patch, page: undefined } })
}

function toggleCategory(slug: string) {
  const next = selectedCategory.value === slug ? '/catalog' : `/catalog/${slug}`

  // Сторінку скидаємо, інші фільтри лишаємо — людина звужує вибір, а не
  // починає з нуля.
  router.push({ path: next, query: { ...route.query, page: undefined } })
}

function toggleBrand(brand: string) {
  pushQuery({ brand: selectedBrand.value === brand ? undefined : brand })
}

function resetFilters() {
  router.push({ path: '/catalog' })
}
</script>

<template>
  <div class="catalog-filters">
    <div class="mb-4">
      <h6 class="fw-semibold mb-3">Категорії</h6>

      <!-- Категорія вибирається одна: кнопки, а не чекбокси, які обіцяють
           множинний вибір і мовчки знімають попередню галку. -->
      <div v-for="cat in categories" :key="cat.id" class="mb-1">
        <button
          type="button"
          class="filter-option"
          :class="{ 'is-active': selectedCategory === cat.slug }"
          :aria-pressed="selectedCategory === cat.slug"
          :disabled="!cat.products_count"
          @click="toggleCategory(cat.slug)"
        >
          <span class="filter-option__name">{{ cat.name }}</span>
        </button>

        <div v-if="cat.children?.length" class="ps-2 mt-1">
          <template v-for="child in cat.children" :key="child.id">
            <button
              type="button"
              class="filter-option filter-option--sm"
              :class="{ 'is-active': selectedCategory === child.slug }"
              :aria-pressed="selectedCategory === child.slug"
              :disabled="!child.products_count"
              @click="toggleCategory(child.slug)"
            >
              <span class="filter-option__name">{{ child.name }}</span>
            </button>

            <!-- Третій рівень (PRO → Масаж тіла → Масажні олії, Обличчя → Суха шкіра). -->
            <div v-if="child.children?.length" class="ps-3">
              <button
                v-for="leaf in child.children"
                :key="leaf.id"
                type="button"
                class="filter-option filter-option--sm"
                :class="{ 'is-active': selectedCategory === leaf.slug }"
                :aria-pressed="selectedCategory === leaf.slug"
                :disabled="!leaf.products_count"
                @click="toggleCategory(leaf.slug)"
              >
                <span class="filter-option__name">{{ leaf.name }}</span>
              </button>
            </div>
          </template>
        </div>
      </div>
    </div>

    <div v-if="showBrands" class="mb-4">
      <h6 class="fw-semibold mb-3">Бренд</h6>
      <button
        v-for="brand in brands"
        :key="brand"
        type="button"
        class="filter-option"
        :class="{ 'is-active': selectedBrand === brand }"
        :aria-pressed="selectedBrand === brand"
        @click="toggleBrand(brand)"
      >
        <span class="filter-option__name">{{ brand }}</span>
      </button>
    </div>

    <button
      type="button"
      class="btn btn-outline-secondary w-100"
      :disabled="!hasFilters"
      @click="resetFilters"
    >
      Скинути всі фільтри
    </button>
  </div>
</template>
