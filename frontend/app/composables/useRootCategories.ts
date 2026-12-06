/**
 * Верхні розділи каталогу для підвалу. Раніше список був вписаний руками
 * й розходився з базою (ART17, «Лікувальні препарати» після перейменувань).
 */
export const useRootCategories = () => {
  const config = useRuntimeConfig()
  return useAsyncData('root-categories', () =>
    $fetch<{ id: number, name: string, slug: string }[]>(`${config.public.apiBase}/categories`),
    { default: () => [] }
  )
}
