/**
 * Посилання для дзвінка. Номери в адмінці пишуть як завгодно: «+38 (063) …»,
 * «063 …». Без «+» телефон набирає 380… як місцевий номер, і виклик не йде.
 */
export function telHref(phone?: string | null): string {
  const digits = String(phone ?? '').replace(/\D/g, '')
  if (!digits) return ''

  return `tel:+${digits.length === 10 && digits.startsWith('0') ? `38${digits}` : digits}`
}
