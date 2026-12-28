import { Capacitor } from '@capacitor/core'
import { App } from '@capacitor/app'
import { Browser } from '@capacitor/browser'
import { StatusBar, Style } from '@capacitor/status-bar'
import { SplashScreen } from '@capacitor/splash-screen'

export default defineNuxtPlugin(async () => {
  // У браузері нативних API немає — плагін тут нічого не робить.
  if (!Capacitor.isNativePlatform()) return

  const router = useRouter()

  try {
    await StatusBar.setStyle({ style: Style.Light })
    await StatusBar.setBackgroundColor({ color: '#ffffff' })
  } catch {
    // StatusBar недоступний на деяких пристроях — не критично.
  }

  // Апаратна кнопка «назад» на Android: гортаємо історію,
  // а з кореневого екрана згортаємо застосунок замість білого екрана.
  // «Назад» спершу закриває те, що відкрито поверх екрана: фото на весь
  // екран, діалог, панель фільтрів, пошук. Інакше жест вів би на попередню
  // сторінку, лишаючи оверлей висіти.
  function closeOverlay(): boolean {
    const w = window as any

    if (document.querySelector('.pswp--open') && w.pswp?.close) {
      w.pswp.close()
      return true
    }

    const modal = document.querySelector('.modal.show')
    if (modal) {
      w.bootstrap?.Modal.getInstance(modal)?.hide()
      return true
    }

    const panel = document.querySelector('.offcanvas.show')
    if (panel) {
      w.bootstrap?.Offcanvas.getInstance(panel)?.hide()
      return true
    }

    // Власні оверлеї (пошук, підписка) вже вміють закриватися по Escape.
    if (document.querySelector('.search-overlay, .subscribe-overlay')) {
      document.dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape', bubbles: true }))
      return true
    }

    return false
  }

  App.addListener('backButton', ({ canGoBack }) => {
    if (closeOverlay()) return

    if (canGoBack && router.currentRoute.value.path !== '/') {
      router.back()
    } else {
      App.exitApp()
    }
  })

  // Повернення з зовнішнього браузера після оплати LiqPay:
  // pelovit://order/success?... → відповідний маршрут усередині застосунку.
  App.addListener('appUrlOpen', ({ url }) => {
    Browser.close().catch(() => {})

    // URL із кастомною схемою не розбирається через new URL() передбачувано:
    // для non-special схем host лишається порожнім, а весь шлях осідає
    // в pathname. Тому зрізаємо схему вручну.
    const withoutScheme = url.replace(/^[a-z][a-z0-9+.-]*:\/\//i, '')
    const [rawPath = '', query] = withoutScheme.split('?')
    const path = `/${rawPath.replace(/^\/+|\/+$/g, '')}`

    router.push(query ? `${path}?${query}` : path)
  })

  await SplashScreen.hide()
})
