<script setup lang="ts">
// Демо-кабінет застосунку: показує, як виглядатиме особистий кабінет.
// Дані покупця тут вигадані — на бекенді ще немає ні реєстрації, ні входу,
// ні історії замовлень. Справжні лише товари з API, обране й кошик.
import { useCartStore } from '~/stores/cart'
import { useWishlistStore } from '~/stores/wishlist'

const config = useRuntimeConfig()

// На сайті сторінки не існує: макет кабінету живе тільки в застосунку.
if (!config.public.isApp) {
  throw createError({ statusCode: 404, message: 'Сторінку не знайдено', fatal: true })
}

useHead({ title: 'Профіль — PELOVIT', meta: [{ name: 'robots', content: 'noindex' }] })

const { data: settings } = await useSettings()
const { data: home } = await useFetch<any>(`${config.public.apiBase}/home`)

const { imgSrc } = useProduct()
const { add: toast } = useToast()
const cart = useCartStore()
const wishlist = useWishlistStore()

const supportPhone = computed(() => settings.value?.phone || '+38 (063) 309-03-03')

const user = {
  name: 'Олена Шевченко',
  initials: 'ОШ',
  phone: '+38 (067) 123-45-67',
  level: 'Срібний рівень',
  discount: 5,
  nextLevel: 'Золотого',
  nextDiscount: 7,
  spent: 3760,
  target: 5000,
  bonuses: 320,
  promoCodes: 2,
}

const progress = Math.round((user.spent / user.target) * 100)
const money = (n: number) => `${n.toLocaleString('uk-UA')} ₴`

// Замовлення складаємо зі справжніх товарів каталогу, щоб макет був живим.
const orders = computed(() => {
  const products: any[] = home.value?.allProducts ?? []
  if (products.length < 5) return []

  return [
    { id: 1248, date: '24 грудня 2026', status: 'В дорозі', tone: 'active', note: 'Нова Пошта · очікується 29 грудня', items: products.slice(0, 2) },
    { id: 1231, date: '9 грудня 2026', status: 'Доставлено', tone: 'done', note: 'Отримано у відділенні №12', items: products.slice(2, 5) },
  ].map(order => ({
    ...order,
    total: order.items.reduce((sum, item) => sum + Math.round(Number(item.price)), 0),
  }))
})

// «Повторити» працює по-справжньому: товари замовлення лягають у кошик.
function repeat(order: { id: number; items: any[] }) {
  order.items.forEach(item => cart.add({
    id: item.id,
    name: item.name,
    price: parseFloat(String(item.price)),
    image: item.image,
    slug: item.slug,
  }, 1))

  toast(`Товари із замовлення №${order.id} додано до кошика`, 'cart')
}

function demo() {
  toast('Це демо-кабінет: розділ з\'явиться разом із реєстрацією', 'info')
}

const shop = [
  { to: '/promotions', label: 'Акції', hint: 'Знижки та спеціальні пропозиції' },
  { to: '/order/track', label: 'Відстежити замовлення', hint: 'Статус за посиланням із листа' },
  { to: '/journal', label: 'Блог', hint: 'Поради та клінічні спостереження' },
]

const company = [
  { to: '/about', label: 'Про нас' },
  { to: '/masters', label: 'Майстрам' },
  { to: '/opt', label: 'Оптові закупівлі' },
  { to: '/kontractne-vyrobnyctvo', label: 'Контрактне виробництво' },
  { to: '/contacts', label: 'Контакти та магазини' },
  { to: '/oplata-i-dostavka', label: 'Оплата і доставка' },
  { to: '/obmin-ta-povernennya', label: 'Обмін та повернення' },
  { to: '/oferta', label: 'Публічна оферта' },
  { to: '/polityka-konfidentsiynosti', label: 'Політика конфіденційності' },
]

const socials = computed(() => [
  { name: 'instagram', url: settings.value?.instagram_url },
  { name: 'facebook', url: settings.value?.facebook_url },
  { name: 'youtube', url: settings.value?.youtube_url },
  { name: 'telegram', url: settings.value?.telegram_url },
].filter(s => s.url))
</script>

<template>
  <div class="acc">
    <p class="acc-demo">Демо · так виглядатиме особистий кабінет</p>

    <section class="acc-hero">
      <div class="acc-hero__top">
        <span class="acc-avatar">{{ user.initials }}</span>
        <div class="acc-hero__who">
          <strong>{{ user.name }}</strong>
          <small>{{ user.phone }}</small>
        </div>
        <button type="button" class="acc-hero__edit" aria-label="Редагувати профіль" @click="demo">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
        </button>
      </div>

      <div class="acc-level">
        <div class="acc-level__row">
          <span>{{ user.level }} · знижка {{ user.discount }}%</span>
          <span>{{ money(user.spent) }} / {{ money(user.target) }}</span>
        </div>
        <div class="acc-level__bar"><i :style="{ width: `${progress}%` }" /></div>
        <small>Ще {{ money(user.target - user.spent) }} до {{ user.nextLevel }} рівня та знижки {{ user.nextDiscount }}%</small>
      </div>
    </section>

    <div class="acc-stats">
      <button type="button" @click="demo">
        <strong>{{ user.bonuses }}</strong>
        <span>бонусів</span>
      </button>
      <NuxtLink to="/wishlist">
        <strong>{{ wishlist.count }}</strong>
        <span>в обраному</span>
      </NuxtLink>
      <button type="button" @click="demo">
        <strong>{{ user.promoCodes }}</strong>
        <span>промокоди</span>
      </button>
    </div>

    <div class="acc-title">
      <h2>Мої замовлення</h2>
      <button type="button" @click="demo">Усі</button>
    </div>

    <article v-for="order in orders" :key="order.id" class="acc-order">
      <header>
        <div>
          <strong>№{{ order.id }}</strong>
          <small>{{ order.date }}</small>
        </div>
        <span class="acc-chip" :class="`acc-chip--${order.tone}`">{{ order.status }}</span>
      </header>

      <div class="acc-order__items">
        <NuxtLink v-for="item in order.items" :key="item.id" :to="`/product/${item.slug}`" :aria-label="item.name">
          <img :src="imgSrc(item.image)" :alt="item.name" loading="lazy" decoding="async">
        </NuxtLink>
      </div>

      <footer>
        <div>
          <small>{{ order.note }}</small>
          <strong>{{ money(order.total) }}</strong>
        </div>
        <button v-if="order.tone === 'done'" type="button" class="acc-btn" @click="repeat(order)">Повторити</button>
        <button v-else type="button" class="acc-btn acc-btn--ghost" @click="demo">Відстежити</button>
      </footer>
    </article>

    <div class="acc-title"><h2>Доставка</h2></div>
    <button type="button" class="acc-row" @click="demo">
      <span class="acc-row__icon"><AppIcon name="map-marker" size="20" /></span>
      <span class="acc-row__text">
        <strong>Нова Пошта, відділення №12</strong>
        <small>Одеса, вул. Преображенська, 34</small>
      </span>
      <AppIcon name="chevron-right" size="18" />
    </button>

    <div class="acc-title"><h2>Магазин</h2></div>
    <ul class="acc-list">
      <li v-for="item in shop" :key="item.to">
        <NuxtLink :to="item.to" class="acc-link">
          <span>
            {{ item.label }}
            <small>{{ item.hint }}</small>
          </span>
          <AppIcon name="chevron-right" size="18" />
        </NuxtLink>
      </li>
    </ul>

    <div class="acc-title"><h2>Pelovit</h2></div>
    <ul class="acc-list">
      <li v-for="item in company" :key="item.to">
        <NuxtLink :to="item.to" class="acc-link">
          <span>{{ item.label }}</span>
          <AppIcon name="chevron-right" size="18" />
        </NuxtLink>
      </li>
    </ul>

    <a :href="telHref(supportPhone)" class="acc-call">
      <span class="acc-row__icon"><AppIcon name="phone" size="20" /></span>
      <span class="acc-row__text">
        <small>Консультація фахівця</small>
        <strong>{{ supportPhone }}</strong>
      </span>
    </a>

    <div v-if="socials.length" class="acc-socials">
      <a v-for="s in socials" :key="s.name" :href="s.url" target="_blank" rel="noopener" :aria-label="s.name">
        <AppIcon :name="s.name" size="22" />
      </a>
    </div>

    <button type="button" class="acc-logout" @click="demo">Вийти з акаунта</button>
  </div>
</template>

<style scoped>
.acc {
  max-width: 640px;
  margin: 0 auto;
  padding: 12px 16px 32px;
}
.acc small { display: block; }

.acc-demo {
  width: fit-content;
  margin: 0 auto 12px;
  padding: 5px 12px;
  border-radius: 9999px;
  background: var(--accent-tint);
  color: var(--accent-dark);
  font-size: .75rem;
  font-weight: 600;
}

/* ── Картка покупця ── */
.acc-hero {
  padding: 18px;
  border-radius: 24px;
  background: var(--brand-700);
  color: var(--surface);
}
.acc-hero__top {
  display: flex;
  align-items: center;
  gap: 14px;
}
.acc-avatar {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 56px;
  height: 56px;
  border-radius: 50%;
  background: var(--brand-200);
  color: var(--brand-700);
  font-size: 1.15rem;
  font-weight: 700;
  letter-spacing: .02em;
}
.acc-hero__who { flex: 1; min-width: 0; }
.acc-hero__who strong { display: block; font-size: 1.2rem; font-weight: 600; }
.acc-hero__who small { opacity: .75; font-size: .85rem; }
.acc-hero__edit {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 44px;
  height: 44px;
  border: 0;
  border-radius: 50%;
  background: rgba(255, 255, 255, .12);
  color: inherit;
}
.acc-level { margin-top: 18px; }
.acc-level__row {
  display: flex;
  justify-content: space-between;
  gap: 8px;
  font-size: .85rem;
  font-weight: 500;
}
.acc-level__bar {
  height: 8px;
  margin: 8px 0;
  border-radius: 9999px;
  background: rgba(255, 255, 255, .18);
  overflow: hidden;
}
.acc-level__bar i {
  display: block;
  height: 100%;
  border-radius: inherit;
  background: var(--brand-200);
  animation: acc-fill .9s ease both;
}
@keyframes acc-fill { from { width: 0; } }
.acc-level small { opacity: .75; font-size: .8rem; }

/* ── Три цифри ── */
.acc-stats {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 10px;
  margin-top: 12px;
}
.acc-stats > * {
  display: flex;
  flex-direction: column;
  align-items: center;
  padding: 14px 6px;
  border: 0;
  border-radius: 20px;
  background: var(--surface);
  color: var(--text);
  text-decoration: none;
  transition: transform .15s ease;
}
.acc-stats > *:active { transform: scale(.96); }
.acc-stats strong { color: var(--brand-700); font-size: 1.4rem; font-weight: 700; line-height: 1.2; }
.acc-stats span { color: var(--text-subtle); font-size: .8rem; }

/* ── Заголовки розділів ── */
.acc-title {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin: 26px 4px 10px;
}
.acc-title h2 {
  margin: 0;
  color: var(--text-subtle);
  font-size: .8rem;
  font-weight: 600;
  letter-spacing: .08em;
  text-transform: uppercase;
}
.acc-title button {
  padding: 4px 0 4px 12px;
  border: 0;
  background: none;
  color: var(--brand-300);
  font-size: .9rem;
  font-weight: 600;
}

/* ── Замовлення ── */
.acc-order {
  margin-bottom: 10px;
  padding: 16px;
  border-radius: 24px;
  background: var(--surface);
}
.acc-order header,
.acc-order footer {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
}
.acc-order header strong { font-size: 1.05rem; font-weight: 600; }
.acc-order small { color: var(--text-subtle); font-size: .8rem; }
.acc-order footer strong { font-size: 1.1rem; font-weight: 700; }
.acc-order__items {
  display: flex;
  gap: 8px;
  margin: 14px 0;
}
.acc-order__items a {
  width: 64px;
  height: 64px;
  border: 1px solid var(--border);
  border-radius: 14px;
  background: var(--surface);
  overflow: hidden;
}
.acc-order__items img { width: 100%; height: 100%; object-fit: contain; }
.acc-chip {
  padding: 5px 12px;
  border-radius: 9999px;
  font-size: .8rem;
  font-weight: 600;
  white-space: nowrap;
}
.acc-chip--active { background: var(--accent-tint); color: var(--accent-dark); }
.acc-chip--done { background: var(--surface-tint); color: var(--brand-700); }
.acc-btn {
  min-height: 44px;
  padding: 0 20px;
  border: 1px solid var(--brand-700);
  border-radius: 14px;
  background: var(--brand-700);
  color: var(--surface);
  font-weight: 600;
  transition: transform .15s ease;
}
.acc-btn:active { transform: scale(.96); }
.acc-btn--ghost { background: transparent; color: var(--brand-700); }

/* ── Рядки та списки ── */
.acc-row,
.acc-call {
  display: flex;
  align-items: center;
  gap: 14px;
  width: 100%;
  padding: 14px 16px;
  border: 0;
  border-radius: 24px;
  background: var(--surface);
  color: var(--text);
  text-align: left;
  text-decoration: none;
}
.acc-call { margin-top: 26px; }
.acc-row__icon {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  width: 44px;
  height: 44px;
  border-radius: 50%;
  background: var(--surface-tint);
  color: var(--brand-700);
}
.acc-row__text { flex: 1; min-width: 0; }
.acc-row__text strong { display: block; font-weight: 600; }
.acc-row__text small { color: var(--text-subtle); font-size: .8rem; }
.acc-row > svg { color: var(--text-subtle); flex-shrink: 0; }

.acc-list {
  margin: 0;
  padding: 0;
  list-style: none;
  border-radius: 24px;
  background: var(--surface);
  overflow: hidden;
}
.acc-list li + li { border-top: 1px solid var(--border); }
.acc-link {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  min-height: 56px;
  padding: 12px 16px;
  color: var(--text);
  font-weight: 500;
  text-decoration: none;
}
.acc-link:active { background: var(--surface-tint); }
.acc-link small { color: var(--text-subtle); font-size: .8rem; font-weight: 400; }
.acc-link svg { color: var(--text-subtle); flex-shrink: 0; }

.acc-socials {
  display: flex;
  justify-content: center;
  gap: 12px;
  margin-top: 26px;
}
.acc-socials a {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 48px;
  height: 48px;
  border-radius: 50%;
  background: var(--surface);
  color: var(--brand-700);
}
.acc-logout {
  display: block;
  margin: 22px auto 0;
  padding: 10px 16px;
  border: 0;
  background: none;
  color: var(--text-subtle);
  font-weight: 500;
}
</style>
