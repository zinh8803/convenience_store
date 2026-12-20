export function formatVnd(amount: number): string {
  const rounded = Math.round(amount)
  return `${rounded.toLocaleString('vi-VN')} ₫`
}

export function formatDateTimeVn(isoString: string | null | undefined): string {
  if (!isoString) {
    return '—'
  }
  const date = new Date(isoString)
  if (Number.isNaN(date.getTime())) {
    return isoString
  }
  return new Intl.DateTimeFormat('vi-VN', {
    dateStyle: 'short',
    timeStyle: 'short',
    timeZone: 'Asia/Ho_Chi_Minh',
  }).format(date)
}

export function formatDateVn(isoOrDate: string | null | undefined): string {
  if (!isoOrDate) {
    return '—'
  }
  const date = new Date(isoOrDate)
  if (Number.isNaN(date.getTime())) {
    return isoOrDate
  }
  return new Intl.DateTimeFormat('vi-VN', {
    day: '2-digit',
    month: '2-digit',
    year: 'numeric',
    timeZone: 'Asia/Ho_Chi_Minh',
  }).format(date)
}

export function parseAvailableQty(qtyString: string): number {
  const parsed = Number.parseFloat(qtyString)
  if (Number.isNaN(parsed)) {
    return 0
  }
  return Math.max(0, Math.floor(parsed))
}

export function haversineKm(
  lat1: number,
  lon1: number,
  lat2: number,
  lon2: number,
): number {
  const toRad = (deg: number) => (deg * Math.PI) / 180
  const earthRadiusKm = 6371
  const dLat = toRad(lat2 - lat1)
  const dLon = toRad(lon2 - lon1)
  const a =
    Math.sin(dLat / 2) ** 2 +
    Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) * Math.sin(dLon / 2) ** 2
  const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a))
  return Math.round(earthRadiusKm * c * 100) / 100
}

export function generateUuid(): string {
  if (typeof crypto !== 'undefined' && 'randomUUID' in crypto) {
    return crypto.randomUUID()
  }
  return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, (char) => {
    const rand = Math.floor(Math.random() * 16)
    const value = char === 'x' ? rand : (rand & 0x3) | 0x8
    return value.toString(16)
  })
}

export function generateRequestId(): string {
  return `rq_${Math.random().toString(36).slice(2, 10)}`
}

export function createArtworkSvg(
  emoji: string,
  title: string,
  accentStart: string,
  accentEnd: string,
  tag?: string,
): string {
  const safeTitle = title
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .slice(0, 28)
  const safeTag = (tag ?? 'FRESHMART 24/7')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')

  const svg = `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 400 280" width="400" height="280">
    <defs>
      <linearGradient id="bg" x1="0%" y1="0%" x2="100%" y2="100%">
        <stop offset="0%" stop-color="${accentStart}" />
        <stop offset="100%" stop-color="${accentEnd}" />
      </linearGradient>
    </defs>
    <rect width="400" height="280" rx="20" fill="url(#bg)" />
    <circle cx="330" cy="52" r="76" fill="rgba(255,255,255,0.14)" />
    <circle cx="64" cy="238" r="64" fill="rgba(255,255,255,0.1)" />
    <rect x="24" y="22" width="136" height="28" rx="14" fill="rgba(255,255,255,0.22)" />
    <text x="92" y="40" font-family="Segoe UI, system-ui, sans-serif" font-size="11" font-weight="700" fill="#ffffff" text-anchor="middle">${safeTag}</text>
    <text x="200" y="152" font-family="Segoe UI Emoji, Apple Color Emoji, sans-serif" font-size="74" text-anchor="middle">${emoji}</text>
    <text x="200" y="236" font-family="Segoe UI, system-ui, sans-serif" font-size="17" font-weight="700" fill="#ffffff" text-anchor="middle">${safeTitle}</text>
  </svg>`

  return `data:image/svg+xml;utf8,${encodeURIComponent(svg)}`
}
