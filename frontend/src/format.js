export const rupiah = (n) => 'Rp ' + Number(n || 0).toLocaleString('id-ID')

export function daysLeft(iso) {
  if (!iso) return 0
  return Math.ceil((new Date(iso).getTime() - Date.now()) / 86400000)
}

export function dateID(iso) {
  if (!iso) return '-'
  return new Date(iso).toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' })
}

/** Cocokkan aturan backend (config/campus.php) agar pengguna mendapat umpan balik langsung. */
export function parseCampusEmail(email, format) {
  if (!format) return null
  const value = String(email || '').trim().toLowerCase()
  const [local, domain, extra] = value.split('@')
  if (extra !== undefined || !local || domain !== format.domain.toLowerCase()) return null
  const codes = format.faculties.map((f) => f.code).sort((a, b) => b.length - a.length)
  const re = new RegExp(`^([a-z]+(?:\\.[a-z]+){0,3})\\.(${codes.join('|')})(\\d{2})$`)
  const m = local.match(re)
  if (!m) return null
  const faculty = format.faculties.find((f) => f.code === m[2])
  return { code: m[2], faculty: faculty?.name, angkatan: 2000 + Number(m[3]) }
}

export const categoryIcon = (slug) => ({
  'buku-modul': 'book',
  'elektronik': 'laptop',
  'perabot-perlengkapan-kos': 'home',
  'pakaian-almamater': 'shirt',
  'alat-praktikum': 'flask',
  'kendaraan': 'bike',
}[slug] || 'grid')
