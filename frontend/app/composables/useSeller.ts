// Реквізити продавця для юридичних сторінок. Заповнюються в адмінці
// («Налаштування» → «Продавець»); поки порожні — показуємо лише назву магазину.
export const useSeller = () => {
  const { data: settings } = useSettings()

  const name = computed(() => (settings.value?.seller_name as string | undefined)?.trim() || '')
  const taxId = computed(() => (settings.value?.seller_tax_id as string | undefined)?.trim() || '')
  const address = computed(() => (settings.value?.seller_address as string | undefined)?.trim() || '')

  const phones = computed(() =>
    ['phone', 'phone_2', 'phone_3'].map(key => settings.value?.[key]).filter(Boolean) as string[],
  )
  const email = computed(() => (settings.value?.email as string | undefined) || '')

  return { name, taxId, address, phones, email }
}
