// UTM-мітки, з якими відвідувач прийшов на сайт. Запам'ятовуються в браузері
// на 30 днів: замовлення «через тиждень після кліку» теж зараховується рекламі.
// Нові мітки з наступного рекламного переходу замінюють старі.

const STORAGE_KEY = 'pelovit_utm'
const TTL_MS = 30 * 24 * 60 * 60 * 1000
const KEYS = ['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content'] as const

export type UtmData = Partial<Record<(typeof KEYS)[number], string>>

export function captureUtm(query: Record<string, unknown>) {
  if (!import.meta.client) return

  const data: UtmData = {}
  for (const key of KEYS) {
    const raw = query[key]
    const value = (Array.isArray(raw) ? raw[0] : raw)
    if (typeof value === 'string' && value.trim()) data[key] = value.trim().slice(0, 255)
  }
  if (Object.keys(data).length === 0) return

  try {
    localStorage.setItem(STORAGE_KEY, JSON.stringify({ data, ts: Date.now() }))
  } catch {
    // приватний режим чи заповнене сховище — працюємо без міток
  }
}

export function getUtm(): UtmData | undefined {
  if (!import.meta.client) return undefined

  try {
    const stored = JSON.parse(localStorage.getItem(STORAGE_KEY) || 'null')
    if (!stored?.data || Date.now() - Number(stored.ts) > TTL_MS) return undefined
    return stored.data as UtmData
  } catch {
    return undefined
  }
}
