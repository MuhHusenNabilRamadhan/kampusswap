import { api } from './api'

/**
 * Minta link wa.me ke backend (wajib login, nomor tidak pernah tampil di halaman),
 * lalu buka di tab baru. Tab dibuka lebih dulu agar tidak diblokir popup-blocker.
 */
export async function openWhatsapp(itemId) {
  const tab = window.open('about:blank', '_blank')
  try {
    const { data } = await api.get(`/items/${itemId}/whatsapp`)
    if (tab) tab.location.href = data.url
    else window.location.href = data.url
  } catch (e) {
    if (tab) tab.close()
    throw e
  }
}
