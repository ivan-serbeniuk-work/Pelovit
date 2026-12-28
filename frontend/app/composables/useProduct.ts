import { useCartStore } from '~/stores/cart'
import { useWishlistStore } from '~/stores/wishlist'

export const useProduct = () => {
  const cart = useCartStore()
  const wishlist = useWishlistStore()
  const { add: addToast } = useToast()
  const addedToCart = ref<Record<number, boolean>>({})
  const { assetUrl } = useAsset()

  // Короткий відгук вібрацією — лише в застосунку: на сайті телефон
  // вібрувати не повинен.
  const isApp = Boolean(useRuntimeConfig().public.isApp)

  function haptic() {
    if (isApp && import.meta.client) navigator.vibrate?.(12)
  }

  function imgSrc(image: string | null) {
    return assetUrl(image)
  }

  function addToCart(
    product: { id: number; name: string; price: number | string; image: string | null; slug: string },
    qty = 1,
  ) {
    cart.add({ ...product, price: parseFloat(String(product.price)), image: product.image }, qty)
    addedToCart.value[product.id] = true
    haptic()
    addToast(
      qty > 1
        ? `${product.name} — додано ${qty} шт.`
        : `${product.name} — додано до кошика`,
      'cart',
    )
    // Позначка «✓» гасне сама, але кнопка лишається активною: покупець
    // має змогу докласти ще одну штуку, не чекаючи.
    setTimeout(() => { addedToCart.value[product.id] = false }, 1500)
  }

  function toggleWishlist(product: { id: number; name: string; price: number | string; image: string | null; slug: string }) {
    const wasInWishlist = wishlist.has(product.id)
    haptic()
    wishlist.toggle({ ...product, price: parseFloat(String(product.price)), image: product.image })
    addToast(wasInWishlist ? 'Видалено з обраного' : 'Додано до обраного', 'wishlist')
  }

  return { imgSrc, addToCart, toggleWishlist, addedToCart, wishlist }
}
