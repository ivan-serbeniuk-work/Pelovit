// Складання під Capacitor: BUILD_TARGET=app npm run build:app
// У режимі застосунку SSR вимкнено — WebView вантажить статику з диска пристрою.
const isApp = process.env.BUILD_TARGET === 'app'

export default defineNuxtConfig({
  compatibilityDate: '2025-07-15',
  devtools: { enabled: true },
  ssr: !isApp,

  // nuxt-swiper прибрано: він реєстрував swiper/element/bundle на кожній
  // сторінці, хоча в коді використовуються лише Vue-компоненти swiper/vue.
  modules: ['@pinia/nuxt'],

  runtimeConfig: {
    public: {
      // У застосунку немає локального сервера, тому дефолти мусять бути
      // абсолютними: WebView звертається до продакшн-бекенду напряму.
      apiBase:
        process.env.NUXT_PUBLIC_API_BASE ||
        (isApp ? 'https://develop-site.online/api' : 'http://localhost:8000/api'),
      assetBase:
        process.env.NUXT_PUBLIC_ASSET_BASE ||
        (isApp ? 'https://develop-site.online' : 'http://localhost:8000'),
      siteUrl:
        process.env.NUXT_PUBLIC_SITE_URL ||
        (isApp ? 'https://develop-site.online' : 'http://localhost:3000'),
      isApp,
    },
  },

  app: {
    head: {
      // Клас вмикає стилі застосунку (_app.scss); на сайті його немає.
      htmlAttrs: isApp ? { lang: 'uk', class: 'is-app' } : { lang: 'uk' },
      meta: [
        { charset: 'utf-8' },
        { name: 'viewport', content: 'width=device-width, initial-scale=1' },
        { property: 'og:site_name', content: 'PELOVIT' },
        { property: 'og:locale', content: 'uk_UA' },
        { name: 'twitter:card', content: 'summary_large_image' },
        { name: 'twitter:site', content: '@pelovit' },
        // Колір адресного рядка в мобільних браузерах — фірмовий синій.
        { name: 'theme-color', content: '#1A7B9E' },
      ],
      link: [
        // Іконки: без явних тегів Google бере лише /favicon.ico за замовчуванням
        // і вимагає мінімум 48px, а iOS без apple-touch-icon малює скріншот.
        { rel: 'icon', href: '/favicon.ico', sizes: 'any' },
        { rel: 'icon', type: 'image/png', sizes: '192x192', href: '/icon-192.png' },
        { rel: 'apple-touch-icon', sizes: '180x180', href: '/apple-touch-icon.png' },
        { rel: 'manifest', href: '/site.webmanifest' },
        // Раннє з'єднання з CDN шрифтів — інакше DNS+TLS до gstatic починається
        // лише після завантаження CSS і затримує промальовування тексту.
        { rel: 'preconnect', href: 'https://fonts.googleapis.com' },
        { rel: 'preconnect', href: 'https://fonts.gstatic.com', crossorigin: '' },
        {
          rel: 'stylesheet',
          href: 'https://fonts.googleapis.com/css2?family=Inter+Tight:wght@300;400;500;600;700&display=swap',
        },
        {
          rel: 'stylesheet',
          href: 'https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css',
        },
        // Font Awesome прибрано — усі 9 іконок, що використовувались,
        // тепер інлайнові SVG у компоненті <AppIcon>.
      ],
      script: [
        {
          src: 'https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js',
          tagPosition: 'bodyClose',
        },
      ],
    },
  },

  css: ['~/assets/sass/main.scss'],

  // Проксі працює лише на веб-збірці (Nitro). У застосунку зображення
  // тягнуться напряму з assetBase через useAsset().
  routeRules: isApp
    ? {}
    : {
        '/images/**': { proxy: 'http://localhost:8000/images/**' },
        '/products/**': { proxy: 'http://localhost:8000/products/**' },

        // Нове дерево каталогу (грудень 2026): старі слаги категорій,
        // які зникли або перейменовані, — на їхніх наступників.
        '/catalog/likuvalni': { redirect: { to: '/catalog/medychni-vyroby', statusCode: 301 } },
        '/catalog/med-vyroby': { redirect: { to: '/catalog/medychni-vyroby', statusCode: 301 } },
        '/catalog/shkt': { redirect: { to: '/catalog/medychni-vyroby', statusCode: 301 } },
        '/catalog/stomatologiya': { redirect: { to: '/catalog/medychni-vyroby', statusCode: 301 } },
        '/catalog/zagalne': { redirect: { to: '/catalog/medychni-vyroby', statusCode: 301 } },
        '/catalog/kompleksi': { redirect: { to: '/catalog/korektsiia-fihury', statusCode: 301 } },
        '/catalog/zdorove-skhudnennia': { redirect: { to: '/catalog/korektsiia-fihury', statusCode: 301 } },
        '/catalog/zdorovi-dity': { redirect: { to: '/catalog/korektsiia-fihury', statusCode: 301 } },
        '/catalog/zdorovyj-khrebet': { redirect: { to: '/catalog/korektsiia-fihury', statusCode: 301 } },
        '/catalog/zdorove-dykhannia': { redirect: { to: '/catalog/korektsiia-fihury', statusCode: 301 } },
        '/catalog/ruki': { redirect: { to: '/catalog/ruky-ta-nohy', statusCode: 301 } },
        '/catalog/nogi': { redirect: { to: '/catalog/ruky-ta-nohy', statusCode: 301 } },
        '/catalog/tilo': { redirect: { to: '/catalog/kosmetika', statusCode: 301 } },

        // Ребрендинг PELOVIT-R -> PELOVIT: старі URL статей
        '/journal/likuvalni-procedury-z-pelovit-r-dlya-oblychchya': {
          redirect: { to: '/journal/likuvalni-procedury-z-pelovit-dlya-oblychchya', statusCode: 301 },
        },
        '/journal/sklad-dermis-helyu-pelovit-r': {
          redirect: { to: '/journal/sklad-dermis-helyu-pelovit', statusCode: 301 },
        },
      },

  nitro: isApp ? { preset: 'static' } : {},

  // Плавна зміна екранів у застосунку (View Transitions API у WebView).
  experimental: { viewTransition: isApp },

  vite: {
    css: {
      preprocessorOptions: {
        scss: {
          silenceDeprecations: ['legacy-js-api'],
        },
      },
    },
  },
})
